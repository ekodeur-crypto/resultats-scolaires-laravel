<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Contracts\View\View;

/** Historique des envois de notifications. Jamais de note dans le texte (RB-COM-001). */
class ConfigurationController extends Controller
{
    public function historiqueNotifications(): View
    {
        $envois = Notification::query()->with('destinataire')->latest('id')->limit(100)->get()
            ->map(fn (Notification $n): array => [
                'date' => ($n->envoyee_le ?? $n->created_at)?->format('d/m/Y H:i') ?? '—',
                'declencheur' => $n->declencheur->libelle(),
                'destinataires' => $n->destinataire?->name ?? '—',
                'etat' => $n->etat,
            ])->all();

        return view('espaces.administration.configuration.historique-notifications', [
            'envois' => $envois,
        ]);
    }
}
