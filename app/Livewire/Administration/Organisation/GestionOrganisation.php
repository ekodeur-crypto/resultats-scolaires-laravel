<?php

namespace App\Livewire\Administration\Organisation;

use App\Actions\Pedagogie\DefinirCoefficient;
use App\Actions\Pedagogie\EnregistrerClasse;
use App\Actions\Pedagogie\EnregistrerCycle;
use App\Actions\Pedagogie\EnregistrerMatiere;
use App\Actions\Pedagogie\EnregistrerNiveau;
use App\Actions\Pedagogie\EnseignerMatiere;
use App\Actions\Pedagogie\OuvrirClasse;
use App\Enums\StatutInscription;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\ClasseAnnuelle;
use App\Models\Cycle;
use App\Models\Matiere;
use App\Models\MatiereEnseignee;
use App\Models\Niveau;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Organisation pédagogique : classes, matières et niveaux, en trois onglets (F-CFG-002, F-PED-003 à 005).
 * Chaque opération contrôle son droit, valide et écrit au journal.
 */
#[Title('Organisation')]
class GestionOrganisation extends Component
{
    use AnneeDeTravail;
    #[Url(as: 'onglet')]
    public string $onglet = 'classes';


    public bool $formulaire = false;

    /** @var array<string, string> */
    public array $saisie = [];
    public function mount(): void
    {
        if (! array_key_exists($this->onglet, $this->onglets())) {
            $this->onglet = 'classes';
        }
    }

        public function updatedOnglet(): void
    {
        $this->fermer();
    }

    public function ouvrir(): void
    {
        $this->fermer();
        $this->saisie = array_fill_keys(['nom', 'niveau', 'effectif', 'libelle', 'code', 'coefficient', 'cycle', 'ordre'], '');
        $this->formulaire = true;
    }

    public function fermer(): void
    {
        $this->reset('formulaire', 'saisie');
        $this->resetValidation();
    }

    public function creerNiveau(EnregistrerCycle $cycles, EnregistrerNiveau $niveaux): void
    {
        $this->authorize('configuration.configurer_niveaux');
        $this->validate([
            'saisie.cycle' => ['required', 'string', 'max:120'],
            'saisie.libelle' => ['required', 'string', 'max:120'],
            'saisie.ordre' => ['required', 'integer', 'between:1,999'],
        ], attributes: ['saisie.cycle' => 'cycle', 'saisie.libelle' => 'nom', 'saisie.ordre' => 'ordre']);

        $this->executerOperation(fn () => DB::transaction(function () use ($cycles, $niveaux): void {
            $cycle = Cycle::query()->where('libelle', trim($this->saisie['cycle']))->first()
                ?? $cycles->executer(auth()->user(), [
                    'libelle' => $this->saisie['cycle'],
                    'ordre' => (int) Cycle::query()->max('ordre') + 1,
                ]);

            $niveaux->executer(auth()->user(), [
                'cycle_id' => $cycle->id,
                'code' => Str::upper(Str::slug($this->saisie['libelle'])),
                'libelle' => $this->saisie['libelle'],
                'ordre' => (int) $this->saisie['ordre'],
            ]);
        }));

        $this->terminer('Niveau créé.');
    }

    public function creerClasse(EnregistrerClasse $classes, OuvrirClasse $ouverture): void
    {
        $this->authorize('configuration.configurer_classes');
        $this->validate([
            'saisie.nom' => ['required', 'string', 'max:120'],
            'saisie.niveau' => ['required', 'integer'],
            'saisie.effectif' => ['nullable', 'integer', 'min:1'],
        ], attributes: ['saisie.nom' => 'nom', 'saisie.niveau' => 'niveau', 'saisie.effectif' => 'effectif maximum']);

        $annee = $this->anneeDeTravail();

        if ($annee === null) {
            $this->addError('general', 'Créez d’abord une année scolaire.');

            return;
        }

        $this->executerOperation(fn () => DB::transaction(function () use ($classes, $ouverture, $annee): void {
            $classe = $classes->executer(auth()->user(), [
                'niveau_id' => (int) $this->saisie['niveau'],
                'code' => Str::upper(Str::slug($this->saisie['nom'])),
                'nom' => $this->saisie['nom'],
            ]);

            $ouverture->executer(auth()->user(), $annee, $classe, [
                'effectif_maximum' => filled($this->saisie['effectif'] ?? null) ? (int) $this->saisie['effectif'] : null,
            ]);
        }));

        $this->terminer('Classe créée.');
    }

    public function creerMatiere(EnregistrerMatiere $matieres, EnseignerMatiere $enseignement, DefinirCoefficient $coefficients): void
    {
        $this->authorize('configuration.configurer_matieres');
        $this->validate([
            'saisie.libelle' => ['required', 'string', 'max:120'],
            'saisie.code' => ['required', 'string', 'max:30'],
            'saisie.niveau' => ['nullable', 'integer', 'required_with:saisie.coefficient'],
        ], attributes: ['saisie.libelle' => 'nom', 'saisie.code' => 'code', 'saisie.niveau' => 'niveau', 'saisie.coefficient' => 'coefficient']);

        $annee = $this->anneeDeTravail();
        $niveau = filled($this->saisie['niveau'] ?? null) ? (int) $this->saisie['niveau'] : null;

        if ($niveau !== null && $annee === null) {
            $this->addError('general', 'Créez d’abord une année scolaire.');

            return;
        }

        $this->executerOperation(fn () => DB::transaction(function () use ($matieres, $enseignement, $coefficients, $annee, $niveau): void {
            // Une matière déjà au catalogue s'ajoute à un autre niveau sans être recréée.
            $matiere = Matiere::query()->where('libelle', trim($this->saisie['libelle']))->first()
                ?? $matieres->executer(auth()->user(), ['libelle' => $this->saisie['libelle'], 'code' => $this->saisie['code']]);

            if ($niveau === null) {
                return;
            }

            $enseignee = $enseignement->executer(auth()->user(), $annee, $matiere, ['niveau_id' => $niveau]);

            if (filled($this->saisie['coefficient'] ?? null)) {
                $coefficients->executer(auth()->user(), $enseignee, ['valeur' => trim($this->saisie['coefficient'])]);
            }
        }));

        $this->terminer('Matière enregistrée.');
    }

    public function render(): View
    {
        $annee = $this->anneeDeTravail();
        $niveaux = Niveau::query()->with('cycle')->withCount('classes')->orderBy('ordre')->get();

        return view('livewire.administration.organisation.gestion-organisation', [
            'onglets' => $this->onglets(),
            'classes' => $annee === null ? [] : ClasseAnnuelle::query()
                ->where('annee_scolaire_id', $annee->id)
                ->with(['niveau', 'titulaire'])
                ->withCount(['inscriptions' => fn ($q) => $q->where('statut', StatutInscription::Validee)])
                ->orderBy('libelle')->get()
                ->map(fn (ClasseAnnuelle $c): array => [
                    'nom' => $c->libelle,
                    'niveau' => $c->niveau->libelle,
                    'eleves' => $c->inscriptions_count,
                    'titulaire' => $c->titulaire?->nomComplet() ?? '—',
                ])->all(),
            'matieres' => $this->matieres($annee?->id),
            'niveaux' => $niveaux->map(fn (Niveau $n): array => [
                'nom' => $n->libelle,
                'classes' => $n->classes_count,
                'cycle' => $n->cycle->libelle,
            ])->all(),
            'choixNiveaux' => $niveaux->where('actif', true)->pluck('libelle', 'id')->all(),
            'annee' => $annee?->intitule ?? '—',
        ]);
    }

    /** @return list<array{nom: string, coefficient: string, niveaux: string}> */
    private function matieres(?int $annee): array
    {
        $enseignees = MatiereEnseignee::query()
            ->where('annee_scolaire_id', $annee)
            ->with(['coefficients', 'niveau', 'serie', 'classeAnnuelle'])
            ->get()->groupBy('matiere_id');

        return Matiere::query()->orderBy('libelle')->get()->map(function (Matiere $matiere) use ($enseignees): array {
            $lignes = $enseignees->get($matiere->id, collect());

            return [
                'nom' => $matiere->libelle,
                'coefficient' => $lignes
                    ->map(fn (MatiereEnseignee $m): ?string => $m->coefficients->sortByDesc('applicable_du')->first()?->valeur)
                    ->filter(fn (?string $v): bool => $v !== null)->unique()->implode(', ') ?: '—',
                'niveaux' => $lignes
                    ->map(fn (MatiereEnseignee $m): ?string => $m->classeAnnuelle?->libelle ?? $m->niveau?->libelle ?? $m->serie?->libelle)
                    ->unique()->implode(', ') ?: '—',
            ];
        })->all();
    }

    private function terminer(string $message): void
    {
        $this->fermer();
        session()->flash('statut', $message);
    }

    /** @return array<string, string> */
    private function onglets(): array
    {
        return ['classes' => 'Classes', 'matieres' => 'Matières', 'niveaux' => 'Niveaux et séries'];
    }
}
