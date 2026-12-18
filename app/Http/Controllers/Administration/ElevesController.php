<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoEtablissement;
use Illuminate\Contracts\View\View;

/**
 * Dossier d'un élève : identité, parents associés, parcours (maquette « Dossier élève »).
 * MAQUETTE : données de démonstration. La liste, la création, le changement de classe et l'association
 * parent-élève sont des composants Livewire.
 * Avant les vraies données : middleware 'auth' + Policy, et élève chargé dans le périmètre de
 * l'utilisateur, jamais par son seul identifiant d'URL (SEC-003).
 */
class ElevesController extends Controller
{
    public function show(string $eleve): View
    {
        $dossier = DonneesDemoEtablissement::dossier($eleve);
        abort_if($dossier === null, 404);

        return view('espaces.administration.eleves.show', ['dossier' => $dossier]);
    }
}
