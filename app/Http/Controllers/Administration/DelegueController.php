<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoDelegue;
use Illuminate\Contracts\View\View;

/**
 * Accueil de l'administrateur délégué (maquette « Administrateur délégué · Accueil »).
 * MAQUETTE : données de démonstration, menu réduit (Navigation::delegue()).
 * Au lot 1, il n'y aura pas d'espace séparé : l'accueil et le menu de l'espace Administration seront filtrés
 * par les permissions de l'utilisateur (Autorisation::peut()). Masquer un lien ne protège rien : chaque route
 * garde sa Policy (SEC-001, SEC-002).
 */
class DelegueController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.administration.delegue.accueil', [
            'contexte' => DonneesDemoDelegue::contexte(),
            'chiffres' => DonneesDemoDelegue::chiffres(),
            'permissions' => DonneesDemoDelegue::permissions(),
        ]);
    }
}
