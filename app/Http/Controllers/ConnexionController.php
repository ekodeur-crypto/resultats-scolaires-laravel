<?php

namespace App\Http\Controllers;

use App\Http\Requests\Acces\ConnexionRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Page de connexion (maquette 1 du canevas « Refonte des écrans »).
 *
 * MAQUETTE (lot 0) : le formulaire est validé mais n'identifie personne ; il mène au choix de
 * l'espace. Lot 1 : authentification réelle, limitation des tentatives, journal des connexions
 * (SEC-001, F-AUD-001), et redirection des visiteurs non connectés vers la route « connexion »
 * (->redirectGuestsTo dans bootstrap/app.php).
 */
class ConnexionController extends Controller
{
    public function create(): View
    {
        return view('espaces.acces.connexion');
    }

    public function store(ConnexionRequest $request): RedirectResponse
    {
        return redirect()->route('espaces');
    }
}
