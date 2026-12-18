<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoResultats;
use Illuminate\Contracts\View\View;

/**
 * Liste des délibérations par classe (maquette 29). MAQUETTE : données de démonstration.
 * La délibération d'une classe est un composant Livewire (DeliberationClasse).
 * Avant les vraies données : middleware 'auth' + Policy (SEC-001, SEC-002).
 */
class DeliberationsController extends Controller
{
    public function index(): View
    {
        return view('espaces.administration.deliberations.index', [
            'classes' => DonneesDemoResultats::deliberations(),
        ]);
    }
}
