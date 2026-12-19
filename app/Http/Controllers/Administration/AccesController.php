<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoAcces;
use Illuminate\Contracts\View\View;

/**
 * Détail d'un compte utilisateur (maquette « Détail utilisateur »). MAQUETTE : données de démonstration.
 * La liste, les profils, les permissions et la création sont des composants Livewire.
 *
 * Réinitialiser l'accès et désactiver un compte sont sensibles : permission propre (SEC-004), confirmation
 * (pas encore maquettée), audit (RB-AUD-002). Un compte désactivé n'est jamais supprimé (règles § 3).
 * Avant les vraies données : middleware 'auth' + Policy, compte chargé dans le périmètre de l'utilisateur (SEC-003).
 */
class AccesController extends Controller
{
    public function show(string $utilisateur): View
    {
        $detail = DonneesDemoAcces::detail($utilisateur);
        abort_if($detail === null, 404);

        return view('espaces.administration.acces.show', ['detail' => $detail]);
    }
}
