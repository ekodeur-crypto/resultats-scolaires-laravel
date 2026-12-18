<?php

namespace App\Livewire\Administration\Deliberations;

use App\Enums\DecisionDeliberation;
use App\Support\DonneesDemoResultats;
use Illuminate\Contracts\View\View;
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
 * À faire au lot 7 : $this->authorize() dans chaque action (SEC-002), saisie du motif (pas encore maquettée),
 * Action ValiderDeliberation en transaction, journal d'audit (RB-AUD-002).
 */
#[Title('Délibération')]
class DeliberationClasse extends Component
{
    #[Locked]
    public string $classe = '';

    /** @var array<string, string> identifiant d'élève => décision finale choisie */
    public array $decisions = [];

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
        $this->validate([
            'decisions.*' => ['required', 'in:'.implode(',', array_keys(DecisionDeliberation::options()))],
        ], [
            'decisions.*.in' => 'Choisissez une décision valide pour chaque élève.',
        ]);

        // TODO lot 7 : motif obligatoire pour toute décision différente de la proposition ; Action + audit.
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
