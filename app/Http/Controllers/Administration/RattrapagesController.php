<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoRattrapages;
use Illuminate\Contracts\View\View;

/**
 * Rattrapages d'un examen (maquette « Rattrapage »). MAQUETTE : données de démonstration.
 * Une note manquante n'est jamais comptée comme zéro (RB-NOT-004) ; la règle de rattrapage est un paramètre de
 * l'examen (RB-CFG-002). À faire au lot 4 : middleware 'auth' + Policy, périmètre de l'utilisateur (SEC-003).
 */
class RattrapagesController extends Controller
{
    public function index(): View
    {
        return view('espaces.administration.notes.rattrapages', [
            'examen' => DonneesDemoRattrapages::examen(),
            'rattrapages' => DonneesDemoRattrapages::rattrapages(),
            'regle' => DonneesDemoRattrapages::regle(),
        ]);
    }
}
