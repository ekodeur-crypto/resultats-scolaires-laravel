<?php

namespace App\Livewire\Administration\Examens;

use App\Enums\EtatExamen;
use App\Support\DonneesDemoExamens;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Liste des examens de l'année, avec recherche et filtres (maquette 26). MAQUETTE : données de démonstration.
 * Avant les vraies données : $this->authorize() et requête filtrée par le périmètre de l'utilisateur (SEC-002, SEC-003).
 */
#[Title('Examens')]
class ListeExamens extends Component
{
    public string $recherche = '';

    public string $periode = 'toutes';

    public string $etat = 'tous';

    public function render(): View
    {
        $examens = array_values(array_filter(
            DonneesDemoExamens::examens(),
            fn (array $e): bool => ($this->recherche === '' || mb_stripos($e['nom'], $this->recherche) !== false)
                && ($this->periode === 'toutes' || $e['periode'] === $this->periode)
                && ($this->etat === 'tous' || $e['etat']->value === $this->etat),
        ));

        return view('livewire.administration.examens.liste-examens', [
            'examens' => $examens,
            'periodes' => DonneesDemoExamens::periodes(),
            'optionsPeriodes' => ['toutes' => 'Toutes les périodes'] + DonneesDemoExamens::periodes(),
            'optionsEtats' => ['tous' => 'Tous les états'] + array_column(
                array_map(fn (EtatExamen $e): array => [$e->value, $e->libelle()], EtatExamen::cases()),
                1,
                0,
            ),
            'annee' => '2026-2027',
        ]);
    }
}
