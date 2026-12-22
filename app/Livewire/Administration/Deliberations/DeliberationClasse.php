<?php

namespace App\Livewire\Administration\Deliberations;

use App\Enums\DecisionDeliberation;
use App\Support\DonneesDemoResultats;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Délibération d'une classe : proposition automatique, conseil de classe, décision finale (maquette 30).
 * MAQUETTE : rien n'est enregistré.
 *
 * La proposition automatique n'est qu'une recommandation, la décision finale revient au proviseur ;
 * proposition initiale et proposition du conseil sont conservées séparément ; modifier une proposition
 * demande un motif (règles § 3). Seule une classe dont les résultats sont validés se délibère.
 *
 * À faire au lot 7 : $this->authorize() dans chaque action (SEC-002), saisie du motif à faire valider
 * (elle n'est pas maquettée), Action ValiderDeliberation en transaction, journal d'audit (RB-AUD-002).
 */
#[Title('Délibération')]
class DeliberationClasse extends Component
{
    #[Locked]
    public string $classe = '';

    /** @var array<string, string> identifiant d'élève => décision finale choisie */
    public array $decisions = [];

    /** @var array<string, string> identifiant d'élève => motif, si la décision diffère de la proposition */
    public array $motifs = [];

    public function mount(string $classe): void
    {
        $deliberation = DonneesDemoResultats::deliberation($classe);
        abort_if($deliberation === null || ! $deliberation['valides'], 404);

        $this->classe = $classe;

        foreach (DonneesDemoResultats::elevesDeliberation() as $id => $eleve) {
            $this->decisions[$id] = $eleve['decision']->value;
        }
    }

    public function validerLesDecisions(): void
    {
        $this->authorize('deliberations.valider');

        // Une propriété publique vient du navigateur : on part des élèves de la classe, pas des clés reçues (SEC-003).
        $regles = [];
        foreach (DonneesDemoResultats::elevesDeliberation() as $id => $eleve) {
            $regles["decisions.{$id}"] = ['required', Rule::enum(DecisionDeliberation::class)];

            if (($this->decisions[$id] ?? null) !== $eleve['proposition']->value) {
                $regles["motifs.{$id}"] = ['required', 'string', 'min:3'];
            }
        }

        $this->validate($regles, [
            'decisions.*' => 'Choisissez une décision valide pour chaque élève.',
            'motifs.*' => 'Indiquez le motif de cette décision.',
        ]);

        // TODO lot 7 : Action ValiderDeliberation (transaction, motif conservé, audit).
        session()->flash('statut', 'Décisions validées (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        return view('livewire.administration.deliberations.deliberation-classe', [
            'deliberation' => DonneesDemoResultats::deliberation($this->classe),
            'eleves' => DonneesDemoResultats::elevesDeliberation(),
            'options' => DecisionDeliberation::options(),
            'annee' => '2026-2027',
        ]);
    }
}
