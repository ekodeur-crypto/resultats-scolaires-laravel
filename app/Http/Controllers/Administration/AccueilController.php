<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Tableau de bord du proviseur (F-STA-001). MAQUETTE : données de démonstration.
 */
class AccueilController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        // Sans le tableau de bord global (MP-001 § 3.14), on arrive sur l'accueil de l'administrateur délégué.
        if ($request->user()->cannot('statistiques.consulter_tableau_bord')) {
            return redirect()->route('administration.delegue.accueil');
        }

        return view('espaces.administration.accueil.index', [
            'examen' => DonneesDemo::contexte()['examen'],
            'classes' => DonneesDemo::classes(),
        ]);
    }
}
