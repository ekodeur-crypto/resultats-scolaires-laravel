<?php

namespace App\Livewire\Administration\Examens;

use App\Support\DonneesDemoExamens;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Création d'un examen : informations, classes, matières et coefficients, règles (maquette 27).
 * MAQUETTE : rien n'est enregistré.
 *
 * À faire au lot 4 : $this->authorize() dans chaque action (SEC-002), Action CreerExamen en transaction.
 * La configuration (coefficients, barèmes, règles) est conservée AVEC l'examen : elle ne change jamais
 * si la configuration générale change plus tard (RB-CFG-002).
 */
#[Title('Nouvel examen')]
class CreerExamen extends Component
{
    public string $nom = 'Examen trimestriel';

    public string $type = 'trimestriel';

    public string $periode = 't1';

    public string $debut = '2026-11-24';

    public string $fin = '2026-12-05';

    /** @var list<string> */
    public array $classes = ['6e-a', '6e-b', '5e-a', '5e-b', '4e-a', '3e-a'];

    /** @var array<string, array{coef: string, bareme: string}> */
    public array $matieres = [];

    public string $absenceJustifiee = 'exclue';

    public string $absenceInjustifiee = 'etablissement';

    public string $rattrapage = 'meilleure_note';

    public function mount(): void
    {
        foreach (DonneesDemoExamens::matieres() as $matiere) {
            $this->matieres[$matiere['slug']] = ['coef' => (string) $matiere['coef'], 'bareme' => (string) $matiere['bareme']];
        }
    }

    public function enregistrerBrouillon(): void
    {
        $this->authorize('examens.creer');

        $this->valider(brouillon: true);
    }

    public function ouvrir(): void
    {
        $this->authorize('examens.creer');

        $this->valider(brouillon: false);
    }

    private function valider(bool $brouillon): void
    {
        $this->validate([
            'nom' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:'.implode(',', array_keys(DonneesDemoExamens::types()))],
            'periode' => ['required', 'in:'.implode(',', array_keys(DonneesDemoExamens::periodes()))],
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after_or_equal:debut'],
            'classes' => ['required', 'array', 'min:1'],
            'classes.*' => ['in:'.implode(',', array_keys(DonneesDemoExamens::classes()))],
            'matieres.*.coef' => ['required', 'regex:/^\d{1,2}$/'],
            'matieres.*.bareme' => ['required', 'regex:/^\d{1,3}$/'],
        ], [
            'nom.required' => 'Donnez un nom à l’examen.',
            'debut.required' => 'Indiquez la date de début.',
            'fin.required' => 'Indiquez la date de fin.',
            'fin.after_or_equal' => 'La date de fin ne peut pas précéder la date de début.',
            'classes.required' => 'Choisissez au moins une classe.',
            'matieres.*.coef.regex' => 'Le coefficient est un nombre entier.',
            'matieres.*.bareme.regex' => 'Le barème est un nombre entier.',
        ]);

        // TODO lot 4 : Action CreerExamen (transaction, audit F-AUD-005) ; ouverture = changement d'état.
        session()->flash('statut', $brouillon
            ? 'Brouillon enregistré (maquette : rien n’est enregistré).'
            : 'Examen ouvert (maquette : rien n’est enregistré).');
    }

    public function render(): View
    {
        return view('livewire.administration.examens.creer-examen', [
            'types' => DonneesDemoExamens::types(),
            'periodes' => DonneesDemoExamens::periodes(),
            'classesDisponibles' => DonneesDemoExamens::classes(),
            'matieresDisponibles' => DonneesDemoExamens::matieres(),
            'regles' => DonneesDemoExamens::regles(),
        ]);
    }
}
