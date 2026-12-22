<?php

namespace App\Livewire\Administration\Annees;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Création d'une année scolaire et choix de ce qui est repris de l'année précédente (maquette « Nouvelle année »).
 * MAQUETTE : rien n'est enregistré.
 *
 * Les élèves ne changent pas de classe automatiquement : les promotions sont appliquées séparément, à partir
 * de décisions validées. Rien n'est repris sans choix explicite.
 * À faire au lot 2 : $this->authorize() (SEC-002), Action CreerAnneeScolaire en transaction, audit (RB-AUD-002).
 */
#[Title('Nouvelle année scolaire')]
class CreerAnnee extends Component
{
    public string $nom = '2027-2028';

    public string $debut = '2027-09-01';

    public string $fin = '2028-07-15';

    /** @var array<string, bool> */
    public array $reprise = ['structure' => true, 'matieres' => true, 'affectations' => true, 'parametres' => true];

    public function creer(): void
    {
        $this->authorize('annees.creer');

        $this->validate([
            'nom' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after:debut'],
            'reprise.*' => ['boolean'],
        ], [
            'nom.required' => 'Indiquez le nom de l’année.',
            'nom.regex' => 'Le nom s’écrit comme 2027-2028.',
            'debut.required' => 'Indiquez la date de début.',
            'fin.required' => 'Indiquez la date de fin.',
            'fin.after' => 'La fin doit être après le début.',
        ]);

        // TODO lot 2 : Action CreerAnneeScolaire (reprise choisie, transaction, audit).
        session()->flash('statut', 'Année créée (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        return view('livewire.administration.annees.creer-annee', [
            'precedente' => '2026-2027',
            'choix' => [
                'structure' => 'Reprendre la structure des classes',
                'matieres' => 'Reprendre les matières et coefficients',
                'affectations' => 'Reprendre les affectations des enseignants',
                'parametres' => 'Reprendre les paramètres de calcul',
            ],
        ]);
    }
}
