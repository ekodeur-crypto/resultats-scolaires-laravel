<?php

namespace App\Livewire\Administration\Enseignants;

use App\Livewire\Concerns\OngletsProteges;
use App\Support\DonneesDemoEtablissement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Enseignants, affectations et remplacements, en trois onglets (maquettes « Enseignants », « Affectations »,
 * « Remplacement »). MAQUETTE : rien n'est enregistré. L'onglet est dans l'adresse (?onglet=affectations).
 *
 * Un enseignant ne saisit que les notes des classes et matières qui lui sont affectées (SEC-003). Un remplaçant
 * obtient l'accès à une classe uniquement pour la période du remplacement ; les saisies restent attribuées à
 * leur auteur. À faire au lot 3 : $this->authorize() (SEC-002), Actions en transaction, audit (RB-AUD-002).
 */
#[Title('Enseignants')]
class GestionEnseignants extends Component
{
    use OngletsProteges;

    #[Url(as: 'onglet')]
    public string $onglet = 'enseignants';

    public string $recherche = '';

    public string $absent = 'marie';

    public string $remplacant = 'yaovi';

    public string $classeMatiere = '5e-b-maths';

    public string $debut = '2026-12-15';

    public string $fin = '2026-12-20';

    /** @return array<string, array{string, string}> */
    private function ongletsPossibles(): array
    {
        return [
            'enseignants' => ['Enseignants', 'enseignants.consulter'],
            'affectations' => ['Affectations', 'affectations.consulter_toutes'],
            'remplacements' => ['Remplacements', 'affectations.remplacer'],
        ];
    }

    public function enregistrerRemplacement(): void
    {
        $this->authorize('affectations.remplacer');

        $this->validate([
            'absent' => ['required', 'in:'.implode(',', array_keys(DonneesDemoEtablissement::enseignantsChoix()))],
            'remplacant' => ['required', 'different:absent', 'in:'.implode(',', array_keys(DonneesDemoEtablissement::enseignantsChoix()))],
            'classeMatiere' => ['required', 'in:'.implode(',', array_keys(DonneesDemoEtablissement::classesMatieres()))],
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after_or_equal:debut'],
        ], [
            'remplacant.different' => 'Le remplaçant doit être une autre personne que l’enseignant absent.',
            'debut.required' => 'Indiquez le début du remplacement.',
            'fin.required' => 'Indiquez la fin du remplacement.',
            'fin.after_or_equal' => 'La fin ne peut pas précéder le début.',
        ]);

        // TODO lot 3 : Action EnregistrerRemplacement (accès limité à la période, transaction, audit).
        session()->flash('statut', 'Remplacement enregistré (maquette : rien n’est enregistré).');
    }

    public function annulerRemplacement(): void
    {
        $this->reset('absent', 'remplacant', 'classeMatiere', 'debut', 'fin');
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->cadrerOnglet();

        $enseignants = array_values(array_filter(
            DonneesDemoEtablissement::enseignants(),
            fn (array $e): bool => $this->recherche === '' || mb_stripos($e['nom'], $this->recherche) !== false,
        ));

        return view('livewire.administration.enseignants.gestion-enseignants', [
            'onglets' => $this->onglets(),
            'enseignants' => $enseignants,
            'affectations' => DonneesDemoEtablissement::affectations(),
            'choixEnseignants' => DonneesDemoEtablissement::enseignantsChoix(),
            'choixClassesMatieres' => DonneesDemoEtablissement::classesMatieres(),
            'annee' => '2026-2027',
        ]);
    }
}
