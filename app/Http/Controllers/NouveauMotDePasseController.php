<?php

namespace App\Http\Controllers;

use App\Actions\Administration\Comptes\ChoisirMotDePasse;
use App\Enums\StatutCompte;
use App\Http\Requests\Acces\NouveauMotDePasseRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;

/** Nouveau mot de passe depuis le lien reçu par courriel (maquettes 5 et 6 « lien expiré »). */
class NouveauMotDePasseController extends Controller
{
    public function create(Request $request, string $jeton): View|Response
    {
        $email = $request->string('email')->toString();
        $compte = Password::getUser(['email' => $email, 'statut' => StatutCompte::Actif->value]);

        if ($compte === null || ! Password::tokenExists($compte, $jeton)) {
            return response()->view('espaces.acces.lien-expire', status: 410);
        }

        return view('espaces.acces.nouveau-mot-de-passe', [
            'action' => route('mot-de-passe.enregistrer'),
            'introduction' => 'Compte « '.$compte->identifiant.' ».',
            'jeton' => $jeton,
            'email' => $email,
        ]);
    }

    public function store(NouveauMotDePasseRequest $request, ChoisirMotDePasse $choisir): RedirectResponse|Response
    {
        $resultat = Password::reset([
            'email' => $request->string('email')->toString(),
            'token' => $request->string('jeton')->toString(),
            'password' => $request->validated('password'),
            'statut' => StatutCompte::Actif->value,
        ], fn (User $compte, string $motDePasse) => $choisir->executer($compte, $motDePasse, parLien: true));

        if ($resultat !== Password::PASSWORD_RESET) {
            return response()->view('espaces.acces.lien-expire', status: 410);
        }

        return redirect()->route('connexion')->with('statut', 'Mot de passe enregistré. Vous pouvez vous connecter.');
    }
}
