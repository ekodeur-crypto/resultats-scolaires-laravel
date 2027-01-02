<?php

namespace App\Livewire\Administration\Notes;

use App\Actions\Notes\ChangerEtatFeuille;
use App\Enums\EtatSaisie;
use App\Enums\StatutNote;
use App\Livewire\Concerns\AfficheMessages;
use App\Models\EpreuveClasse;
use App\Models\ParticipationEpreuve;
use App\Support\Autorisation\Autorisation;
use App\Support\Notes\ControleNotes;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Notes d'une feuille : consultation et validation (F-NOT-006, F-NOT-007, SEC-003, SEC-004). */
#[Title('Notes de la classe')]
class DetailNotes extends Component
{
    use AfficheMessages;

    #[Locked]
    public int $feuilleId;

    public bool $confirmationOuverte = false;

    public function mount(string $classe): void
    {
        $this->feuilleId = (int) $classe;
        $this->feuille();
    }

    public function ouvrirConfirmation(): void
    {
        $this->authorize('notes.valider');
        $this->confirmationOuverte = true;
    }

    public function annuler(): void
    {
        $this->confirmationOuverte = false;
    }

    public function valider(ChangerEtatFeuille $changement): void
    {
        $this->authorize('notes.valider');
        $this->confirmationOuverte = false;

        $this->executerOperation(fn () => $changement->executer(auth()->user(), $this->feuille(), EtatSaisie::Validee));

        session()->flash('statut', 'Notes validées.');
    }

    public function render(): View
    {
        $feuille = $this->feuille()->load(['examen', 'classeAnnuelle', 'matiere', 'epreuve']);
        $lignes = ControleNotes::attendues($feuille->presences())->with(['note', 'participation.inscription.eleve'])->get()
            ->sortBy(fn (ParticipationEpreuve $l): string => $l->participation->inscription->eleve->nom.' '.$l->participation->inscription->eleve->prenoms)
            ->values()
            ->map(fn (ParticipationEpreuve $l): array => [
                'nom' => $l->participation->inscription->eleve->nomComplet(),
                'note' => $l->note?->valeur !== null
                    ? str_replace('.', ',', (string) $l->note->valeur)
                    : ($l->statut === null || $l->statut === StatutNote::Present ? 'Manquante' : $l->statut->libelle()),
            ])->all();

        return view('livewire.administration.notes.detail-notes', [
            'feuille' => $feuille,
            'lignes' => $lignes,
            'bareme' => $feuille->epreuve->note_maximale,
        ]);
    }

    /** @return array{examen?: int|null} */
    protected function contexteRefus(): array
    {
        return ['examen' => $this->feuille()->examen_id];
    }

    private function feuille(): EpreuveClasse
    {
        return Autorisation::limiter(EpreuveClasse::query(), auth()->user(), 'notes.consulter')->findOrFail($this->feuilleId);
    }
}
