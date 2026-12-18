<?php

namespace App\Http\Controllers\Eleve;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoEleve;
use Illuminate\Contracts\View\View;

/**
 * Notifications de l'élève (F-COM-*). MAQUETTE : données de démonstration.
 * Avant les vraies données : middleware 'auth' + Policy ; notifications de l'utilisateur connecté seulement.
 */
class NotificationsController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.eleve.notifications.index', [
            'notifications' => DonneesDemoEleve::notifications(),
        ]);
    }
}
