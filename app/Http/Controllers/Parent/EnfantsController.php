<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoParent;
use Illuminate\Contracts\View\View;

/**
 * « Vos enfants » : choix de l'enfant à consulter (maquette 20). MAQUETTE : données de démonstration.
 * Avant les vraies données : middleware 'auth' + Policy ; la liste vient des associations du parent
 * connecté, jamais d'un paramètre de la requête (SEC-003, règles § 2).
 */
class EnfantsController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.parent.enfants.index', [
            'enfants' => DonneesDemoParent::enfants(),
        ]);
    }
}
