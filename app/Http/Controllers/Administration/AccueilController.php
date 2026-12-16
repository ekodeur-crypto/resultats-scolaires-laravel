<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemo;
use Illuminate\Contracts\View\View;

/**
 * Tableau de bord du proviseur (F-STA-001). MAQUETTE : données de démonstration.
 * Avant les vraies données : middleware 'auth' + Policy (SEC-001, SEC-002).
 */
class AccueilController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.administration.accueil.index', [
            'examen' => DonneesDemo::contexte()['examen'],
            'classes' => DonneesDemo::classes(),
        ]);
    }
}
