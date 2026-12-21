<?php

namespace App\Http\Controllers;

use App\Http\Requests\Acces\MotDePasseOublieRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Mot de passe oublié (maquettes 3 « formulaire » et 4 « lien envoyé »).
 *
 * MAQUETTE (lot 0) : aucun e-mail n'est envoyé. Lot 1 : broker de réinitialisation de Laravel ;
 * la réponse restera la même que le compte existe ou non (on ne révèle pas quels comptes existent).
 * La politique de récupération des comptes reste à préciser (CF-001 § 7.5) : aucune durée de
 * validité du lien n'est affichée en attendant.
 */
class MotDePasseOublieController extends Controller
{
    private const CLE_SESSION = 'mot_de_passe_oublie.email';

    public function create(): View
    {
        return view('espaces.acces.mot-de-passe-oublie');
    }

    public function store(MotDePasseOublieRequest $request): RedirectResponse
    {
        $request->session()->put(self::CLE_SESSION, $request->validated('email'));

        return redirect()->route('mot-de-passe.envoye');
    }

    public function envoye(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::CLE_SESSION);

        // Page ouverte directement, sans passer par le formulaire : on y renvoie.
        if ($email === null) {
            return redirect()->route('mot-de-passe.oublie');
        }

        return view('espaces.acces.lien-envoye', ['email' => $email]);
    }
}
