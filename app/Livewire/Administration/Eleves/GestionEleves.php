<?php

namespace App\Livewire\Administration\Eleves;

use App\Enums\EtatEleve;
use App\Support\DonneesDemoEtablissement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Élèves, parents et demandes d'inscription, en trois onglets (maquettes « Élèves », « Parents », « Inscriptions »).
 * MAQUETTE : données de démonstration. L'onglet est dans l'adresse (?onglet=parents).
 * Avant les vraies données : $this->authorize() et requêtes filtrées par le périmètre (SEC-002, SEC-003).
 */
#[Title('Élèves')]
class GestionEleves extends Component
{
    #[Url(as: 'onglet')]
    public string $onglet = 'eleves';

    public string $recherche = '';

    public string $classe = 'toutes';

    public string $etat = 'tous';

    public string $rechercheParent = '';

    public function mount(): void
    {
        if (! array_key_exists($this->onglet, $this->onglets())) {
            $this->onglet = 'eleves';
        }
    }

    /** @return array<string, string> */
    private function onglets(): array
    {
        return ['eleves' => 'Élèves', 'parents' => 'Parents', 'inscriptions' => 'Inscriptions'];
    }

    public function render(): View
    {
        $eleves = array_values(array_filter(
            DonneesDemoEtablissement::eleves(),
            fn (array $e): bool => ($this->recherche === '' || mb_stripos($e['nom'], $this->recherche) !== false || mb_stripos($e['matricule'], $this->recherche) !== false)
                && ($this->classe === 'toutes' || $e['classe'] === $this->classe)
                && ($this->etat === 'tous' || $e['etat']->value === $this->etat),
        ));

        $parents = array_values(array_filter(
            DonneesDemoEtablissement::parents(),
            fn (array $p): bool => $this->rechercheParent === '' || mb_stripos($p['nom'], $this->rechercheParent) !== false,
        ));

        $noms = array_column(DonneesDemoEtablissement::classes(), 'nom');
        $inscriptions = DonneesDemoEtablissement::inscriptions();

        return view('livewire.administration.eleves.gestion-eleves', [
            'onglets' => $this->onglets(),
            'eleves' => $eleves,
            'parents' => $parents,
            'inscriptions' => $inscriptions,
            'optionsClasses' => ['toutes' => 'Toutes les classes'] + array_combine($noms, $noms),
            'optionsEtats' => ['tous' => 'Tous les états'] + array_column(
                array_map(fn (EtatEleve $e): array => [$e->value, $e->libelle()], EtatEleve::cases()),
                1,
                0,
            ),
            'annee' => '2026-2027',
            'totalEleves' => 222,
        ]);
    }
}
