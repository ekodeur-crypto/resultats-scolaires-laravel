<?php

namespace App\Http\Controllers\Eleve;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoEleve;
use Illuminate\Contracts\View\View;

/**
 * Accueil de l'élève : dernier résultat publié (F-ELE-*, F-PUB-*). MAQUETTE : données de démonstration.
 * Avant les vraies données : middleware 'auth' + Policy ; seuls des résultats publiés et ceux de
 * l'élève connecté sont lus (RB-PUB-001, SEC-003).
 */
class AccueilController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.eleve.accueil.index', [
            'resultats' => DonneesDemoEleve::resultats(),
        ]);
    }
}
