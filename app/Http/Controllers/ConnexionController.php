<?php

namespace App\Http\Controllers;

use App\Actions\Administration\SeConnecter;
use App\Enums\EvenementConnexion;
use App\Http\Requests\Acces\ConnexionRequest;
use App\Support\Audit\Journal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Connexion par identifiant (maquette 1, MCD H1) et déconnexion. */
class ConnexionController extends Controller
{
    public function create(): View
    {
        return view('espaces.acces.connexion');
    }

    public function store(ConnexionRequest $request, SeConnecter $seConnecter): RedirectResponse
    {
        $compte = $seConnecter->executer(
            $request->validated('identifiant'),
            $request->validated('password'),
            (string) $request->ip(),
        );

        if (! $compte->estActif()) {
            return redirect()->route('connexion.compte-desactive')->with('statut_compte', $compte->statut->value);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('espaces'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $compte = $request->user();
        Journal::connexion(EvenementConnexion::Deconnexion, $compte->identifiant, $compte, $request->ip());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('connexion');
    }
}
