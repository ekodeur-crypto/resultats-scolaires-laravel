<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoResultats;
use Illuminate\Contracts\View\View;

/**
 * Statistiques sur les résultats validés (maquette 32). MAQUETTE : données de démonstration.
 * Seuls des résultats validés sont comptés ; l'export suit les mêmes restrictions que la consultation (SEC-010).
 * Avant les vraies données : middleware 'auth' + Policy (SEC-001, SEC-002).
 */
class StatistiquesController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.administration.statistiques.index', [
            'statistiques' => DonneesDemoResultats::statistiques(),
        ]);
    }
}
