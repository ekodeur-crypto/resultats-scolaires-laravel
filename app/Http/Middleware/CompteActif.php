<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Un compte désactivé ou suspendu perd l'accès dès sa requête suivante, même déjà connecté (SEC-007, AUT-010). */
class CompteActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $compte = $request->user();

        if ($compte !== null && ! $compte->estActif()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('connexion.compte-desactive')->with('statut_compte', $compte->statut->value);
        }

        return $next($request);
    }
}
