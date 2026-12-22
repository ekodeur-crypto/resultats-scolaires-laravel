<?php

namespace App\Livewire\Administration\Notes;

use App\Rules\NoteSurBareme;
use App\Support\DonneesDemoResultats;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Correction d'une note verrouillée (maquette 25). MAQUETTE : rien n'est enregistré.
 *
 * La correction est autorisée avec un motif obligatoire ; l'ancienne valeur et l'auteur d'origine sont
 * conservés, jamais écrasés (règles § 3, RB-AUD-002). Le choix classe → élève → matière → évaluation sera
 * filtré par le périmètre de l'utilisateur (SEC-003).
 *
 * À faire au lot 5 : $this->authorize() (SEC-002), Action CorrigerNote en transaction, audit,
 * notification de l'enseignant si la case est cochée.
 */
#[Title('Corriger une note verrouillée')]
class CorrigerNote extends Component
{
    public string $classe = '6e-a';

    public string $eleve = 'amoussou-esi';

    public string $matiere = 'maths';

    public string $evaluation = 'examen-trimestriel-t1';

    public string $nouvelleValeur = '';

    public string $motif = '';

    public bool $informer = true;

    public function enregistrer(): void
    {
        $this->authorize('notes.corriger');

        $this->validate([
            'nouvelleValeur' => ['required', new NoteSurBareme(DonneesDemoResultats::correction()['bareme'])],
            'motif' => ['required', 'string', 'min:3'],
        ], [
            'nouvelleValeur.required' => 'Indiquez la nouvelle valeur.',
            'motif.required' => 'Le motif est obligatoire pour corriger une note verrouillée.',
            'motif.min' => 'Expliquez pourquoi cette note doit être corrigée.',
        ]);

        // TODO lot 5 : Action CorrigerNote (ancienne valeur et auteur d'origine conservés, audit).
        session()->flash('statut', 'Correction enregistrée (maquette : rien n’est enregistré).');
        $this->reset('nouvelleValeur', 'motif');
    }

    public function render(): View
    {
        return view('livewire.administration.notes.corriger-note', [
            'donnees' => DonneesDemoResultats::correction(),
            'examen' => 'Examen trimestriel · Trimestre 1',
        ]);
    }
}
