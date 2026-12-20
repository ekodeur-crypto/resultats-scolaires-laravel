<?php

namespace App\Http\Controllers\Eleve;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoEleve;
use Illuminate\Contracts\View\View;

/**
 * Historique scolaire de l'élève connecté : années et résultats (maquette « Historique »).
 * MAQUETTE : données de démonstration. Seuls les bulletins publiés sont consultables ; l'élève ne voit que
 * son propre parcours (SEC-003). À faire au lot 9 : middleware 'auth' + Policy.
 */
class HistoriqueController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.eleve.historique.index', [
            'annees' => DonneesDemoEleve::historique(),
        ]);
    }
}
