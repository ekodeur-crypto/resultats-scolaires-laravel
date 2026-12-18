<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Suivi et contrôle des notes par classe (F-NOT-006, F-NOT-007). MAQUETTE : données de démonstration.
 * Avant les vraies données : middleware 'auth' + Policy, et classe chargée dans le périmètre
 * de l'utilisateur, jamais par son seul identifiant d'URL (SEC-003).
 */
class NotesController extends Controller
{
    public function index(): View
    {
        return view('espaces.administration.notes.index', [
            'examens' => DonneesDemo::examens(),
            'classes' => DonneesDemo::classes(),
        ]);
    }

    public function show(string $classe): View
    {
        $classe = DonneesDemo::classe($classe);
        abort_if($classe === null, 404);

        return view('espaces.administration.notes.show', [
            'examen' => DonneesDemo::contexte()['examen'],
            'classe' => $classe,
            'matieres' => DonneesDemo::matieres(),
            'eleves' => DonneesDemo::eleves(),
        ]);
    }

        /**
     * Valide les notes d'une classe (maquette 24). MAQUETTE : rien n'est enregistré.
     * À faire au lot 6 : permission distincte « valider » (SEC-004), Action ValiderNotes en transaction,
     * verrouillage de la saisie, moyennes calculées, journal d'audit (RB-AUD-002).
     */
    public function valider(string $classe): RedirectResponse
    {
        abort_if(DonneesDemo::classe($classe) === null, 404);

        return redirect()->route('administration.notes.show', $classe)
            ->with('statut', 'Notes validées (maquette : rien n’est enregistré).');
    }
}
