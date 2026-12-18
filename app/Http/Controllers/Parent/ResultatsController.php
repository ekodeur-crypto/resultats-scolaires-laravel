<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoEleve;
use App\Support\DonneesDemoParent;
use Illuminate\Contracts\View\View;

/**
 * Résultats publiés d'un enfant du parent (maquettes 21 et 22). MAQUETTE : données de démonstration.
 * Un identifiant d'enfant modifié à la main doit donner un refus (SEC-003) : ici 404 si l'enfant n'est pas
 * dans la liste du parent ; au lot 9 ce sera une Policy sur l'association parent-élève. Sans identifiant,
 * on affiche le premier enfant.
 */
class ResultatsController extends Controller
{
    public function show(?string $enfant = null): View
    {
        $fiche = DonneesDemoParent::enfant($enfant);
        abort_if($fiche === null, 404);

        return view('espaces.parent.resultats.show', [
            'enfant' => $fiche,
            'enfants' => DonneesDemoParent::enfants(),
            'periode' => DonneesDemoParent::periode(),
            'resultats' => $fiche['publie'] ? DonneesDemoEleve::resultats() : null,
        ]);
    }
}
