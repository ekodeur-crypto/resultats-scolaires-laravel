<?php

namespace App\Http\Controllers\Eleve;

use App\Http\Controllers\Controller;
use App\Support\Famille;
use App\Support\Publication\ResultatsPublies;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Résultats et bulletins publiés de l'élève connecté. Un autre élève ne peut pas être désigné (SEC-003). */
class ResultatsController extends Controller
{
    public function index(Request $requete): View
    {
        return view('espaces.eleve.resultats.index', $this->donnees($requete));
    }

    public function bulletin(Request $requete): View
    {
        return view('espaces.eleve.resultats.bulletin', $this->donnees($requete));
    }

    /** @return array{resultats: Collection<int, mixed>, choisi: mixed} */
    private function donnees(Request $requete): array
    {
        $eleve = Famille::eleve(auth()->user());
        $resultats = $eleve === null ? collect() : ResultatsPublies::lister(auth()->user(), $eleve);

        // Un numéro inconnu ou d'un autre élève n'est pas dans la liste : on montre le plus récent.
        return [
            'eleve' => $eleve,
            'resultats' => $resultats,
            'choisi' => $resultats->firstWhere('id', $requete->integer('resultat')) ?? $resultats->first(),
        ];
    }
}
