<?php

namespace App\Livewire\Enseignant\Appreciations;

use App\Actions\Notes\EnregistrerAppreciation;
use App\Enums\StatutInscription;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\Affectation;
use App\Models\Appreciation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Periode;
use App\Support\Autorisation\Autorisation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Appréciations des élèves d'une classe et d'une matière affectées (F-NOT-005, RB-NOT-012, SEC-003). */
#[Layout('layouts::enseignant')]
#[Title('Appréciations')]
class SaisirAppreciations extends Component
{
    use AnneeDeTravail;

    #[Url]
    public string $affectation = '';

    #[Url]
    public string $periode = '';

    /** @var array<int, string> */
    public array $appreciations = [];

    public function enregistrer(EnregistrerAppreciation $enregistrement): void
    {
        $this->authorize('notes.saisir');
        $this->validate([
            'appreciations.*' => ['nullable', 'string', 'max:255'],
        ], [
            'appreciations.*.max' => 'Une appréciation ne dépasse pas 255 caractères.',
        ]);

        $ligne = $this->affectationChoisie();
        $trimestre = $this->periodeChoisie();
        $matiere = Matiere::query()->findOrFail($ligne->matiere_id);
        $inscriptions = $this->inscriptions($ligne)->keyBy('id');

        $this->appreciations = array_intersect_key($this->appreciations, $inscriptions->all());

        $this->executerOperation(function () use ($enregistrement, $inscriptions, $trimestre, $matiere): void {
            foreach ($this->appreciations as $id => $texte) {
                if (trim((string) $texte) === '') {
                    continue;
                }

                $enregistrement->executer(auth()->user(), $inscriptions[$id], $trimestre, $matiere, $texte);
            }
        });

        session()->flash('statut', 'Appréciations enregistrées.');
    }

    public function render(): View
    {
        $annee = $this->anneeDeTravail();
        $affectations = $this->affectations($annee?->id);
        $periodes = $annee === null ? [] : Periode::query()
            ->where('annee_scolaire_id', $annee->id)
            ->whereDate('date_debut', '<=', today())
            ->orderBy('numero')->pluck('libelle', 'id')->all();

        if ($this->affectation === '' || ! isset($affectations[(int) $this->affectation])) {
            $this->affectation = $affectations === [] ? '' : (string) array_key_first($affectations);
        }

        if ($this->periode === '' || ! isset($periodes[(int) $this->periode])) {
            $this->periode = $periodes === [] ? '' : (string) array_key_first($periodes);
        }

        $eleves = [];

        if ($this->affectation !== '' && $this->periode !== '') {
            $ligne = $this->affectationChoisie();
            $textes = Appreciation::query()
                ->where('periode_id', (int) $this->periode)
                ->where('matiere_id', $ligne->matiere_id)
                ->whereIn('inscription_id', $this->inscriptions($ligne)->pluck('id'))
                ->pluck('texte', 'inscription_id');

            foreach ($this->inscriptions($ligne) as $inscription) {
                $eleves[$inscription->id] = [
                    'nom' => $inscription->eleve->nomComplet(),
                    'appreciation' => $textes[$inscription->id] ?? '',
                ];

                if (! array_key_exists($inscription->id, $this->appreciations)) {
                    $this->appreciations[$inscription->id] = $eleves[$inscription->id]['appreciation'];
                }
            }
        }

        return view('livewire.enseignant.appreciations.saisir-appreciations', [
            'annee' => $annee?->intitule,
            'affectations' => $affectations,
            'periodes' => $periodes,
            'eleves' => $eleves,
        ]);
    }

    /** @return array<int, string> */
    private function affectations(?int $annee): array
    {
        if ($annee === null) {
            return [];
        }

        return Autorisation::limiter(Affectation::query(), auth()->user(), 'notes.saisir')
            ->actives()->where('annee_scolaire_id', $annee)
            ->with(['classeAnnuelle', 'matiere'])
            ->get()
            ->mapWithKeys(fn (Affectation $a): array => [$a->id => $a->classeAnnuelle->libelle.' · '.$a->matiere->libelle])
            ->all();
    }

    private function affectationChoisie(): Affectation
    {
        return Autorisation::limiter(Affectation::query(), auth()->user(), 'notes.saisir')
            ->actives()->with(['classeAnnuelle', 'matiere'])->findOrFail((int) $this->affectation);
    }

    private function periodeChoisie(): Periode
    {
        return Periode::query()->where('annee_scolaire_id', $this->anneeDeTravail()?->id)->findOrFail((int) $this->periode);
    }

    /** @return Collection<int, Inscription> */
    private function inscriptions(Affectation $affectation)
    {
        return Inscription::query()
            ->where(['classe_annuelle_id' => $affectation->classe_annuelle_id, 'statut' => StatutInscription::Validee])
            ->with('eleve')->get()
            ->sortBy(fn (Inscription $i): string => $i->eleve->nom.' '.$i->eleve->prenoms)
            ->values();
    }
}
