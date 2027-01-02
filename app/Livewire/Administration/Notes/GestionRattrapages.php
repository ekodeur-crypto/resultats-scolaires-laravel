<?php

namespace App\Livewire\Administration\Notes;

use App\Actions\Examens\OrganiserRattrapage;
use App\Enums\StatutExamen;
use App\Enums\StatutParticipation;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\Epreuve;
use App\Models\Examen;
use App\Models\Participation;
use App\Support\Autorisation\Autorisation;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Liste et planification des rattrapages (F-EXA-005, RB-EXA-006, RB-NOT-004). */
#[Title('Rattrapages')]
class GestionRattrapages extends Component
{
    use AnneeDeTravail;

    public bool $formulaire = false;

    public string $examen = '';

    public string $epreuve = '';

    /** @var list<string> */
    public array $participations = [];

    public string $date = '';

    public function ouvrir(): void
    {
        $this->authorize('examens.creer_rattrapage');
        $this->formulaire = true;
        $this->date = today()->toDateString();
    }

    public function fermer(): void
    {
        $this->reset('formulaire', 'examen', 'epreuve', 'participations', 'date');
        $this->resetValidation();
    }

    public function updatedExamen(): void
    {
        $this->epreuve = '';
        $this->participations = [];
    }

    public function updatedEpreuve(): void
    {
        $this->participations = [];
    }

    public function planifier(OrganiserRattrapage $organisation): void
    {
        $this->authorize('examens.creer_rattrapage');
        $this->validate([
            'epreuve' => ['required', 'integer'],
            'participations' => ['required', 'array', 'min:1'],
            'participations.*' => ['integer'],
            'date' => ['required', 'date'],
        ], [
            'epreuve.required' => 'Choisissez l’épreuve à rattraper.',
            'participations.required' => 'Choisissez au moins un élève.',
            'participations.min' => 'Choisissez au moins un élève.',
            'date.required' => 'Indiquez la date du rattrapage.',
        ]);

        $initiale = Epreuve::query()->whereNull('epreuve_initiale_id')->findOrFail((int) $this->epreuve);
        Autorisation::exiger(auth()->user(), 'examens.creer_rattrapage', $initiale->examen);

        $this->executerOperation(fn () => $organisation->executer(auth()->user(), $initiale, [
            'participations' => array_map('intval', $this->participations),
            'date' => $this->date,
        ]));

        $this->fermer();
        session()->flash('statut', 'Rattrapage planifié.');
    }

    public function render(): View
    {
        $annee = $this->anneeDeTravail();
        $examens = $annee === null ? collect() : Autorisation::limiter(Examen::query(), auth()->user(), 'examens.consulter')
            ->where('annee_scolaire_id', $annee->id)->orderByDesc('date_debut')->get();

        $lignes = [];
        $rattrapages = $examens->isEmpty() ? collect() : Epreuve::query()
            ->whereIn('examen_id', $examens->pluck('id'))
            ->whereNotNull('epreuve_initiale_id')
            ->where('active', true)
            ->with(['matiere', 'examen', 'classes.presences.note', 'classes.presences.participation.inscription.eleve', 'classes'])
            ->orderBy('date')
            ->get();

        foreach ($rattrapages as $epreuve) {
            foreach ($epreuve->classes as $feuille) {
                foreach ($feuille->presences as $presence) {
                    $lignes[] = [
                        'eleve' => $presence->participation->inscription->eleve->nomComplet(),
                        'matiere' => $epreuve->matiere->libelle,
                        'examen' => $epreuve->examen->intitule,
                        'note' => $presence->note?->valeur !== null ? str_replace('.', ',', (string) $presence->note->valeur) : null,
                        'etat' => $feuille->statut_saisie,
                    ];
                }
            }
        }

        $ouverts = $examens->where('statut', StatutExamen::Ouvert)->pluck('intitule', 'id')->all();
        $epreuves = $this->examen === '' ? [] : Epreuve::query()
            ->where('examen_id', (int) $this->examen)->whereNull('epreuve_initiale_id')->where('active', true)
            ->with('matiere')->orderBy('date')->get()
            ->mapWithKeys(fn (Epreuve $e): array => [$e->id => $e->matiere->libelle.' · '.$e->libelle])->all();

        $eleves = $this->epreuve === '' ? [] : Participation::query()
            ->where('examen_id', (int) $this->examen)
            ->where('statut', StatutParticipation::Active)
            ->whereHas('presences', fn ($q) => $q->whereNotNull('statut')->whereHas('epreuveClasse', fn ($f) => $f->where('epreuve_id', (int) $this->epreuve)))
            ->with('inscription.eleve')
            ->get()
            ->mapWithKeys(fn (Participation $p): array => [$p->id => $p->inscription->eleve->nomComplet()])
            ->all();

        return view('livewire.administration.notes.gestion-rattrapages', [
            'annee' => $annee?->intitule,
            'examenLibelle' => $examens->first()?->intitule ?? 'Aucun examen',
            'rattrapages' => $lignes,
            'regle' => $examens->first()?->regle_rattrapage?->libelle() ?? 'Aucune règle de rattrapage sur le dernier examen',
            'ouverts' => $ouverts,
            'epreuves' => $epreuves,
            'eleves' => $eleves,
        ]);
    }
}
