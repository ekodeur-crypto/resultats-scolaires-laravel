<?php

namespace App\Livewire\Administration\Publication;

use App\Support\DonneesDemoResultats;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Demande de correction après publication (maquette 35). MAQUETTE : rien n'est enregistré.
 *
 * Une correction après publication suit une procédure exceptionnelle : demande avec motif, examen,
 * approbation si nécessaire, recalcul et nouvelle version des documents, élèves et parents prévenus.
 * La publication précédente est conservée. Motif obligatoire (règles § 3).
 * Les boutons d'envoi ne figurent pas sur la maquette (coupée en bas) : « Annuler » et « Envoyer la demande » sont ajoutés.
 *
 * À faire au lot 9 : $this->authorize() (SEC-002), Action DemanderCorrection en transaction, audit (RB-AUD-002).
 */
#[Title('Demande de correction')]
class DemanderCorrection extends Component
{
    public string $publication = 'p1';

    public string $eleve = 'amoussou-esi';

    public string $matiere = 'maths';

    public string $nouvelleValeur = '';

    public string $motif = '';

    public function envoyer(): void
    {
        $this->validate([
            // De 0 à 20, virgule ou point, deux décimales au plus — sans passer par un float.
            'nouvelleValeur' => ['required', 'regex:/^(20([.,]0{1,2})?|(1\d|\d)([.,]\d{1,2})?)$/'],
            'motif' => ['required', 'string', 'min:3'],
        ], [
            'nouvelleValeur.required' => 'Indiquez la nouvelle valeur.',
            'nouvelleValeur.regex' => 'Note entre 0 et '.DonneesDemoResultats::correction()['bareme'].'.',
            'motif.required' => 'Le motif est obligatoire.',
            'motif.min' => 'Expliquez pourquoi cette note doit être corrigée.',
        ]);

        // TODO lot 9 : Action DemanderCorrection (transaction, audit, notification du valideur).
        session()->flash('statut', 'Demande envoyée (maquette : rien n’est enregistré).');
        $this->reset('nouvelleValeur', 'motif');
    }

    public function render(): View
    {
        return view('livewire.administration.publication.demander-correction', [
            'donnees' => DonneesDemoResultats::correction(),
            'etapes' => DonneesDemoResultats::etapesCorrection(),
        ]);
    }
}
