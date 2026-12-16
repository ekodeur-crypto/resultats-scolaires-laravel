<?php

namespace App\Http\Controllers\Enseignant;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoEnseignant;
use Illuminate\Contracts\View\View;

/**
 * « Mes classes » : les affectations (classe × matière) de l'enseignant (F-ENS-*, F-NOT-001).
 * MAQUETTE : données de démonstration.
 * Avant les vraies données : middleware 'auth' + Policy, et affectations lues dans le périmètre
 * de l'enseignant connecté (SEC-003).
 */
class ClassesController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.enseignant.classes.index', [
            'examen' => DonneesDemoEnseignant::contexte()['examen'],
            'classes' => DonneesDemoEnseignant::classes(),
        ]);
    }
}
