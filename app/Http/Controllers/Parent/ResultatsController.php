<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Support\Famille;
use App\Support\Publication\ResultatsPublies;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Ce qui a été publié pour un enfant du parent connecté. Un identifiant qui n'est pas celui d'un de ses
 * enfants est introuvable (SEC-003) ; sans identifiant, on prend le premier.
 */
class ResultatsController extends Controller
{
    public function show(Request $requete, ?string $enfant = null): View
    {
        $enfants = Famille::enfants(auth()->user());
        $fiche = $enfant === null ? $enfants->first() : $enfants->firstWhere('id', (int) $enfant);
        abort_if($enfant !== null && $fiche === null, 404);
        $resultats = $fiche === null ? collect() : ResultatsPublies::lister(auth()->user(), $fiche);

        return view('espaces.parent.resultats.show', [
            'enfant' => $fiche,
            'enfants' => $enfants,
            'resultats' => $resultats,
            'choisi' => $resultats->firstWhere('id', $requete->integer('resultat')) ?? $resultats->first(),
        ]);
    }
}
