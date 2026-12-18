<?php

namespace App\Livewire\Administration\Organisation;

use App\Support\DonneesDemoEtablissement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Organisation pédagogique : classes, matières, niveaux et séries, en trois onglets (maquettes « Classes »,
 * « Matières », « Niveaux et séries »). MAQUETTE : données de démonstration, boutons de création sans action.
 *
 * Modifier un coefficient n'affecte pas les examens déjà ouverts, qui gardent leur propre configuration
 * (RB-CFG-002). Les coefficients et seuils réglementaires sont des paramètres, jamais des constantes (règles § 1).
 * À faire au lot 2 : $this->authorize() (SEC-002), requêtes réelles, audit des modifications.
 */
#[Title('Organisation')]
class GestionOrganisation extends Component
{
    #[Url(as: 'onglet')]
    public string $onglet = 'classes';

    public function mount(): void
    {
        if (! array_key_exists($this->onglet, $this->onglets())) {
            $this->onglet = 'classes';
        }
    }

    /** @return array<string, string> */
    private function onglets(): array
    {
        return ['classes' => 'Classes', 'matieres' => 'Matières', 'niveaux' => 'Niveaux et séries'];
    }

    public function render(): View
    {
        return view('livewire.administration.organisation.gestion-organisation', [
            'onglets' => $this->onglets(),
            'classes' => DonneesDemoEtablissement::classes(),
            'matieres' => DonneesDemoEtablissement::matieres(),
            'niveaux' => DonneesDemoEtablissement::niveaux(),
            'annee' => '2026-2027',
        ]);
    }
}
