<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoExamens;
use Illuminate\Contracts\View\View;

/**
 * Détail d'un examen : épreuves, dates, barèmes (maquette 28). MAQUETTE : données de démonstration.
 * La liste et la création sont des composants Livewire (ListeExamens, CreerExamen).
 * Avant les vraies données : middleware 'auth' + Policy, et examen chargé dans le périmètre de
 * l'utilisateur, jamais par son seul identifiant d'URL (SEC-003).
 */
class ExamensController extends Controller
{
    public function show(string $examen): View
    {
        $examen = DonneesDemoExamens::examen($examen);
        abort_if($examen === null, 404);

        return view('espaces.administration.examens.show', [
            'examen' => $examen,
            'periodes' => DonneesDemoExamens::periodes(),
            'epreuves' => DonneesDemoExamens::epreuves(),
        ]);
    }
}
