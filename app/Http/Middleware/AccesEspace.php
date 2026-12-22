<?php

namespace App\Http\Middleware;

use App\Support\Autorisation\Espaces;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Ferme un espace aux comptes qui n'en ont pas le rôle (SEC-001, RB-ADM-006). */
class AccesEspace
{
    public function handle(Request $request, Closure $next, string $espace): Response
    {
        abort_unless(Espaces::autorise($request->user(), $espace), 403);

        return $next($request);
    }
}
