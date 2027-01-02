<?php

namespace App\Http\Controllers\Administration;

use App\Actions\Notes\ChangerEtatFeuille;
use App\Enums\EtatSaisie;
use App\Http\Controllers\Controller;
use App\Models\EpreuveClasse;
use App\Support\Autorisation\Autorisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/** Validation d'une feuille de notes (F-NOT-007, SEC-004). La consultation passe par Livewire. */
class NotesController extends Controller
{
    public function valider(int $classe, ChangerEtatFeuille $changement): RedirectResponse
    {
        $feuille = Autorisation::limiter(EpreuveClasse::query(), auth()->user(), 'notes.valider')->findOrFail($classe);

        try {
            $changement->executer(auth()->user(), $feuille, EtatSaisie::Validee);
        } catch (ValidationException $e) {
            return redirect()->route('administration.notes.show', $classe)
                ->withErrors($e->errors());
        }

        return redirect()->route('administration.notes.show', $classe)
            ->with('statut', 'Notes validées.');
    }
}
