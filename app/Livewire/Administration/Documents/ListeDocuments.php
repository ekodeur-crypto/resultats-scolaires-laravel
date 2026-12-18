<?php

namespace App\Livewire\Administration\Documents;

use App\Support\DonneesDemoResultats;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Documents produits à partir de résultats validés : bulletins, relevés, listes, procès-verbaux (maquette 31).
 * MAQUETTE : seul l'onglet « Bulletins » est maquetté ; les exports ne font encore rien.
 *
 * Un document est produit à partir de résultats validés ; une nouvelle version ne supprime pas la précédente.
 * À faire au lot 8 : $this->authorize(), génération PDF (décision D5), exports soumis aux mêmes restrictions
 * que la consultation (SEC-010).
 */
#[Title('Documents')]
class ListeDocuments extends Component
{
    public string $onglet = 'bulletins';

    public function updatedOnglet(): void
    {
        if (! array_key_exists($this->onglet, DonneesDemoResultats::typesDocuments())) {
            $this->onglet = 'bulletins';
        }
    }

    public function render(): View
    {
        return view('livewire.administration.documents.liste-documents', [
            'onglets' => DonneesDemoResultats::typesDocuments(),
            'documents' => DonneesDemoResultats::documents(),
            'examen' => 'Examen trimestriel · Trimestre 1',
        ]);
    }
}
