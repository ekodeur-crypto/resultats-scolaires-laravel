<?php

namespace App\Livewire\Administration\Eleves;

use App\Enums\EtatEleve;
use App\Livewire\Concerns\OngletsProteges;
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
    use OngletsProteges;

    #[Url(as: 'onglet')]
    public string $onglet = 'eleves';

    public string $recherche = '';

    public string $classe = 'toutes';

    public string $etat = 'tous';

    public string $rechercheParent = '';

    /** @return array<string, array{string, string}> */
    private function ongletsPossibles(): array
    {
        return [
            'eleves' => ['Élèves', 'eleves.consulter'],
            'parents' => ['Parents', 'parents.consulter'],
            'inscriptions' => ['Inscriptions', 'inscriptions.consulter'],
        ];
    }

    public function render(): View
    {
        $this->cadrerOnglet();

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
