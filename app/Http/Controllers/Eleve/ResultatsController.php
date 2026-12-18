<?php

namespace App\Http\Controllers\Eleve;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoEleve;
use Illuminate\Contracts\View\View;

/**
 * Résultats et bulletin de l'élève connecté. MAQUETTE : données de démonstration.
 * Avant les vraies données : middleware 'auth' + Policy ; le bulletin est lu pour l'élève
 * connecté uniquement, jamais par un identifiant d'URL (SEC-003). Le PDF vient du lot Documents.
 */
class ResultatsController extends Controller
{
    public function index(): View
    {
        return view('espaces.eleve.resultats.index', [
            'resultats' => DonneesDemoEleve::resultats(),
        ]);
    }

    public function bulletin(): View
    {
        return view('espaces.eleve.resultats.bulletin', [
            'resultats' => DonneesDemoEleve::resultats(),
        ]);
    }
}
