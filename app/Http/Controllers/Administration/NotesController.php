<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemo;
use Illuminate\Contracts\View\View;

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
            'examen' => DonneesDemo::contexte()['examen'],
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
}
