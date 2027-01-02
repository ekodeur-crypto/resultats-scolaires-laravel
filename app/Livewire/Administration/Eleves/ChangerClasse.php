<?php

namespace App\Livewire\Administration\Eleves;

use App\Actions\Eleves\ChangerClasse as Operation;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Support\Autorisation\Autorisation;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Changement de classe d'un élève : l'historique de l'ancienne classe est conservé (F-ELE-006, RB-ELE-007, SEC-003). */
#[Title('Changer de classe')]
class ChangerClasse extends Component
{
    use AnneeDeTravail;

    #[Locked]
    public int $eleveId;

    public string $classe = '';

    public string $dateEffet = '';

    public string $motif = '';

    public function mount(string $eleve): void
    {
        $this->eleveId = (int) $eleve;
        $this->dossier();
        $this->dateEffet = today()->toDateString();
    }

    public function confirmer(Operation $changement): void
    {
        $this->authorize('eleves.changer_classe');

        $this->validate([
            'classe' => ['required', 'in:'.implode(',', array_keys($this->classesPossibles()))],
            'dateEffet' => ['required', 'date'],
            'motif' => ['required', 'string', 'min:3'],
        ], [
            'classe.in' => 'Choisissez une autre classe que la classe actuelle.',
            'dateEffet.required' => 'Indiquez la date d’effet.',
            'motif.required' => 'Le motif est obligatoire pour changer un élève de classe.',
            'motif.min' => 'Expliquez la raison du changement.',
        ]);

        $inscription = $this->inscription();

        if ($inscription === null) {
            $this->signalerErreur('Cet élève n’a pas d’inscription dans l’année en cours.');

            return;
        }

        $nouvelle = Autorisation::limiter(ClasseAnnuelle::query(), auth()->user(), 'eleves.changer_classe')
            ->findOrFail((int) $this->classe);

        $this->executerOperation(fn () => $changement->executer(auth()->user(), $inscription, $nouvelle, [
            'date_effet' => $this->dateEffet,
            'motif' => $this->motif,
        ]));

        session()->flash('statut', 'Changement de classe enregistré.');
        $this->redirectRoute('administration.eleves.show', $this->eleveId);
    }

    public function render(): View
    {
        $dossier = $this->dossier();
        $inscription = $this->inscription();

        return view('livewire.administration.eleves.changer-classe', [
            'fiche' => [
                'id' => $dossier->id,
                'nom' => $dossier->nomComplet(),
                'classe' => $inscription?->classeAnnuelle?->libelle ?? 'Sans classe',
            ],
            'classes' => $this->classesPossibles(),
            'annee' => $this->anneeDeTravail()?->intitule,
        ]);
    }

    private function dossier(): Eleve
    {
        return Autorisation::limiter(Eleve::query(), auth()->user(), 'eleves.changer_classe')->findOrFail($this->eleveId);
    }

    private function inscription(): ?Inscription
    {
        $annee = $this->anneeDeTravail();

        if ($annee === null) {
            return null;
        }

        return Autorisation::limiter(Inscription::query(), auth()->user(), 'eleves.changer_classe')
            ->where(['eleve_id' => $this->eleveId, 'annee_scolaire_id' => $annee->id])
            ->with('classeAnnuelle')
            ->latest('id')
            ->first();
    }

    /** @return array<int, string> les classes de l'année sauf la classe actuelle */
    private function classesPossibles(): array
    {
        $annee = $this->anneeDeTravail();
        $actuelle = $this->inscription()?->classe_annuelle_id;

        if ($annee === null) {
            return [];
        }

        return Autorisation::limiter(ClasseAnnuelle::query(), auth()->user(), 'eleves.changer_classe')
            ->where('annee_scolaire_id', $annee->id)
            ->when($actuelle, fn ($q) => $q->where('id', '!=', $actuelle))
            ->orderBy('libelle')
            ->pluck('libelle', 'id')
            ->all();
    }
}
