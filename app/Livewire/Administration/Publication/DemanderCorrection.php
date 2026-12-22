<?php

namespace App\Livewire\Administration\Publication;

use App\Rules\NoteSurBareme;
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
        $this->authorize('archives.corriger');

        $this->validate([
            'nouvelleValeur' => ['required', new NoteSurBareme(DonneesDemoResultats::correction()['bareme'])],
            'motif' => ['required', 'string', 'min:3'],
        ], [
            'nouvelleValeur.required' => 'Indiquez la nouvelle valeur.',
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
