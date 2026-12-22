<?php

namespace App\Http\Controllers;

use App\Actions\Administration\Comptes\ChoisirMotDePasse;
use App\Http\Requests\Acces\NouveauMotDePasseRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Remplacement du mot de passe provisoire à la première connexion (MCD Q2). */
class PremierMotDePasseController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->user()->doit_changer_mot_de_passe) {
            return redirect()->route('espaces');
        }

        return view('espaces.acces.nouveau-mot-de-passe', [
            'action' => route('mot-de-passe.premier.store'),
            'introduction' => 'Votre mot de passe est provisoire. Choisissez le vôtre pour continuer.',
        ]);
    }

    public function store(NouveauMotDePasseRequest $request, ChoisirMotDePasse $choisir): RedirectResponse
    {
        if ($request->user()->doit_changer_mot_de_passe) {
            $choisir->executer($request->user(), $request->validated('password'));
            $request->session()->regenerate();
        }

        return redirect()->intended(route('espaces'));
    }
}
