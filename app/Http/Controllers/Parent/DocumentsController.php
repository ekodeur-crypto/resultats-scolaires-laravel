<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoParent;
use Illuminate\Contracts\View\View;

/**
 * Documents (bulletin, relevé) d'un enfant du parent (maquette 23). MAQUETTE : données de démonstration.
 * Mêmes garde-fous que ResultatsController ; les PDF viendront du lot Documents par liens signés (SEC-010).
 */
class DocumentsController extends Controller
{
    public function show(?string $enfant = null): View
    {
        $fiche = DonneesDemoParent::enfant($enfant);
        abort_if($fiche === null, 404);

        return view('espaces.parent.documents.show', [
            'enfant' => $fiche,
            'enfants' => DonneesDemoParent::enfants(),
            'documents' => $fiche['publie'] ? DonneesDemoParent::documents() : [],
        ]);
    }
}
