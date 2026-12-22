<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Avec un mot de passe provisoire, on ne fait rien d'autre que le remplacer (MCD Q2). */
class MotDePasseAChanger
{
    public function handle(Request $request, Closure $next): Response
    {
        return $request->user()?->doit_changer_mot_de_passe
            ? redirect()->route('mot-de-passe.premier')
            : $next($request);
    }
}
