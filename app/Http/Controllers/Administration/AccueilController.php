<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Tableau de bord du proviseur (F-STA-001). MAQUETTE : données de démonstration.
 * Avant les vraies données : une Policy (SEC-002).
 */
class AccueilController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        // Un administrateur délégué a son propre accueil, sans les chiffres réservés au proviseur.
        if (! $request->user()->hasRole('proviseur')) {
            return redirect()->route('administration.delegue.accueil');
        }

        return view('espaces.administration.accueil.index', [
            'examen' => DonneesDemo::contexte()['examen'],
            'classes' => DonneesDemo::classes(),
        ]);
    }
}
