<?php

namespace App\Http\Controllers\Eleve;

use App\Http\Controllers\Controller;
use App\Support\Famille;
use App\Support\Publication\ResultatsPublies;
use Illuminate\Contracts\View\View;

/** Parcours de l'élève connecté : ses inscriptions et ce qui lui a été publié (SEC-003). */
class HistoriqueController extends Controller
{
    public function __invoke(): View
    {
        $eleve = Famille::eleve(auth()->user());

        return view('espaces.eleve.historique.index', [
            'eleve' => $eleve,
            'inscriptions' => $eleve?->inscriptions()->with(['anneeScolaire', 'classeAnnuelle'])->latest('id')->get() ?? collect(),
            'resultats' => $eleve === null ? collect() : ResultatsPublies::lister(auth()->user(), $eleve)->groupBy('inscription_id'),
        ]);
    }
}
