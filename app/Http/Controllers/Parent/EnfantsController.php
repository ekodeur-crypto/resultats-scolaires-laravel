<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Support\Famille;
use Illuminate\Contracts\View\View;

/** « Vos enfants » : la liste vient des associations du parent connecté, jamais de la requête (SEC-003). */
class EnfantsController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.parent.enfants.index', ['enfants' => Famille::enfants(auth()->user())]);
    }
}
