<?php

namespace App\Http\Controllers\Eleve;

use App\Http\Controllers\Controller;
use App\Support\Famille;
use App\Support\Publication\ResultatsPublies;
use Illuminate\Contracts\View\View;

/** Accueil de l'élève : son dernier résultat publié (RB-PUB-001, SEC-003). */
class AccueilController extends Controller
{
    public function __invoke(): View
    {
        $eleve = Famille::eleve(auth()->user());

        return view('espaces.eleve.accueil.index', [
            'eleve' => $eleve,
            'publie' => $eleve === null ? null : ResultatsPublies::lister(auth()->user(), $eleve)->first(),
        ]);
    }
}
