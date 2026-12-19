<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoConfiguration;
use Illuminate\Contracts\View\View;

/**
 * Historique des envois de notifications (maquette « Historique des notifications »).
 * MAQUETTE : données de démonstration. La configuration elle-même est le composant Livewire GestionConfiguration.
 * Les notifications ne contiennent jamais les notes. Avant les vraies données : middleware 'auth' + Policy (SEC-002).
 */
class ConfigurationController extends Controller
{
    public function historiqueNotifications(): View
    {
        return view('espaces.administration.configuration.historique-notifications', [
            'envois' => DonneesDemoConfiguration::envois(),
        ]);
    }
}
