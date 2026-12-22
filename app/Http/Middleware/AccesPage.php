<?php

namespace App\Http\Middleware;

use App\Support\Autorisation\PermissionsPages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Refuse une page sans la permission prévue, ou absente de la liste (SEC-001, SEC-002). */
class AccesPage
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(PermissionsPages::autorise($request->user(), $request->route()?->getName()), 403);

        return $next($request);
    }
}
