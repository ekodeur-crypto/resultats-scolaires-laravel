<?php

namespace App\Http\Controllers;

use App\Enums\StatutCompte;
use App\Http\Requests\Acces\MotDePasseOublieRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

/**
 * Mot de passe oublié (maquettes 3 « formulaire » et 4 « lien envoyé »), pour les comptes qui ont un courriel.
 * La réponse est la même que le compte existe ou non : on ne révèle pas quels comptes existent.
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
        $email = $request->validated('email');

        // Après la réponse : sa durée ne trahit pas l'existence du compte, et une panne d'envoi non plus.
        defer(fn () => Password::sendResetLink(['email' => $email, 'statut' => StatutCompte::Actif->value]));

        $request->session()->put(self::CLE_SESSION, $email);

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
