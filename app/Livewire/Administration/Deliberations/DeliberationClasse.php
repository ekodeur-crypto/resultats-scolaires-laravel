<?php

namespace App\Livewire\Administration\Deliberations;

use App\Actions\Configuration\ValiderParametres;
use App\Actions\Deliberations\EnregistrerTypeDecision;
use App\Actions\Deliberations\PreparerDeliberation;
use App\Actions\Deliberations\PreparerInscriptions;
use App\Actions\Deliberations\PreparerProgression;
use App\Actions\Deliberations\ValiderDeliberation;
use App\Enums\EffetDecision;
use App\Enums\StatutDecision;
use App\Livewire\Concerns\SourceDeResultats;
use App\Models\ClasseAnnuelle;
use App\Models\Decision;
use App\Models\Deliberation;
use App\Models\Niveau;
use App\Models\TypeDecision;
use App\Models\VersionProgression;
use App\Support\Autorisation\Autorisation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Délibération d'une classe sur ses résultats annuels : la plateforme propose, le proviseur décide.
 * Une décision différente de la proposition demande un motif (RB-DEL-005).
 */
#[Title('Délibération')]
class DeliberationClasse extends Component
{
    use SourceDeResultats;

    #[Locked]
    public int $classeId;

    public string $seuil = '10';

    /** @var array<int, string> décision => type de décision choisi */
    public array $decisions = [];

    /** @var array<int, string> */
    public array $motifs = [];

    public function mount(string $classe): void
    {
        $this->classeId = (int) $classe;
        $this->classe();
        $this->chargerChoix();
    }

    /** Règle simple : la moyenne annuelle au seuil fait passer, sinon l'élève redouble. */
    public function preparerRegles(EnregistrerTypeDecision $types, PreparerProgression $progression, ValiderParametres $valider): void
    {
        $this->authorize('configuration.modifier_parametres');
        $this->validate(['seuil' => ['required', 'regex:/^\d{1,2}([.,]\d{1,2})?$/']], ['seuil.*' => 'Indiquez la moyenne pour passer, par exemple 10.']);

        $this->executerOperation(fn () => DB::transaction(function () use ($types, $progression, $valider): void {
            $type = fn (EffetDecision $effet, string $libelle): TypeDecision => TypeDecision::query()->where('effet', $effet)->where('active', true)->orderBy('id')->first()
                ?? $types->executer(auth()->user(), ['libelle' => $libelle, 'effet' => $effet->value]);
            $regle = fn (TypeDecision $t, string $comparaison): array => [
                'type_decision_id' => $t->id,
                'conditions' => [['mesure' => 'moyenne_annee', 'comparaison' => $comparaison, 'valeur' => $this->seuil]],
            ];
            $niveaux = $this->niveaux();

            $version = $progression->executer(auth()->user(), [
                'valeur_comparee' => 'affichee',
                'regles' => [
                    $regle($type(EffetDecision::NiveauSuivant, 'Admis'), 'au_moins'),
                    $regle($type(EffetDecision::MemeNiveau, 'Redoublant'), 'moins_que'),
                ],
                'parcours' => $niveaux->map(fn (Niveau $n, int $i): array => ['niveau_id' => $n->id, 'niveau_suivant_id' => $niveaux->get($i + 1)?->id])->all(),
            ]);
            $valider->executer(auth()->user(), $version);
        }));
        session()->flash('statut', 'Règles de passage en vigueur.');
    }

    public function preparer(PreparerDeliberation $preparation): void
    {
        $this->authorize('deliberations.preparer');
        $this->executerOperation(fn () => $preparation->executer(auth()->user(), $this->classe()));
        $this->chargerChoix();
        session()->flash('statut', 'Propositions préparées.');
    }

    public function validerLesDecisions(ValiderDeliberation $validation): void
    {
        $this->authorize('deliberations.valider');
        $deliberation = Deliberation::query()->where('classe_annuelle_id', $this->classe()->id)->firstOrFail();
        $choix = [];
        // On part des élèves de la classe, pas des clés reçues (SEC-003).
        foreach ($deliberation->decisions()->where('statut', '!=', StatutDecision::Validee)->pluck('id') as $id) {
            if (filled($this->decisions[$id] ?? null)) {
                $choix[$id] = ['type_decision_id' => (int) $this->decisions[$id], 'motif' => $this->motifs[$id] ?? null];
            }
        }

        try {
            $validation->executer(auth()->user(), $deliberation, $choix);
        } catch (ValidationException $e) {
            $noms = $deliberation->decisions()->with('inscription.eleve')->get()->keyBy('id');
            $messages = [];

            foreach ($e->errors() as $champ => $textes) {
                $decision = $noms->get((int) (explode('.', $champ)[1] ?? 0));
                $messages[] = ($decision ? $decision->inscription->eleve->nomComplet().' : ' : '').implode(' ', $textes);
            }

            $this->annoncerErreur(implode(' ', $messages));

            throw ValidationException::withMessages(['general' => $messages]);
        }

        session()->flash('statut', 'Décisions validées.');
    }

    public function preparerInscriptions(PreparerInscriptions $preparation): void
    {
        $this->authorize('eleves.creer');
        $deliberation = Deliberation::query()->where('classe_annuelle_id', $this->classe()->id)->firstOrFail();
        $nombre = 0;
        $this->executerOperation(function () use ($preparation, $deliberation, &$nombre): void {
            $nombre = $preparation->executer(auth()->user(), $deliberation)->count();
        });
        session()->flash('statut', "Inscriptions préparées : {$nombre}.");
    }

    public function render(): View
    {
        $classe = $this->classe();
        $deliberation = Deliberation::query()->where('classe_annuelle_id', $classe->id)->first();
        $lignes = $deliberation === null ? collect() : $deliberation->decisions()
            ->with(['inscription.eleve', 'resultat', 'proposition'])->get()
            ->sortBy(fn (Decision $d): string => $d->inscription->eleve->nomComplet())
            ->map(fn (Decision $d): array => [
                'id' => $d->id,
                'nom' => $d->inscription->eleve->nomComplet(),
                'moyenne' => self::moyenne($d->resultat->moyenne_officielle),
                'proposition' => $d->proposition?->libelle ?? 'Aucune',
                'statut' => $d->statut->libelle(),
                'validee' => $d->statut === StatutDecision::Validee,
            ]);
        $niveaux = $this->niveaux();

        return view('livewire.administration.deliberations.deliberation-classe', [
            'classe' => $classe,
            'sansRegles' => VersionProgression::courante() === null,
            'parcours' => $niveaux->map(fn (Niveau $n, int $i): string => $n->libelle.' → '.($niveaux->get($i + 1)?->libelle ?? 'fin de scolarité'))->all(),
            'preparee' => $deliberation !== null,
            'lignes' => $lignes,
            'options' => TypeDecision::query()->where('active', true)->orderBy('ordre')->orderBy('id')->pluck('libelle', 'id')->all(),
        ]);
    }

    private function chargerChoix(): void
    {
        $deliberation = Deliberation::query()->where('classe_annuelle_id', $this->classeId)->first();

        foreach ($deliberation?->decisions()->get() ?? [] as $decision) {
            $this->decisions[$decision->id] = (string) ($decision->choix_id ?? $decision->proposition_id);
            $this->motifs[$decision->id] = (string) $decision->motif;
        }
    }

    private function classe(): ClasseAnnuelle
    {
        return Autorisation::limiter(ClasseAnnuelle::query(), auth()->user(), 'deliberations.consulter')->findOrFail($this->classeId);
    }

    private function niveaux(): Collection
    {
        return Niveau::query()->where('actif', true)->orderBy('ordre')->orderBy('id')->get()->values();
    }
}
