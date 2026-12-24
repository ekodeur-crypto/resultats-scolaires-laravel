<?php

namespace App\Actions\Notifications;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Enums\Canal;
use App\Enums\Declencheur;
use App\Enums\Destinataire;
use App\Models\ParametreNotification;
use App\Models\User;
use App\Support\Autorisation\Autorisation;

/** Choisit quel événement prévient qui (F-COM-004, RB-COM-001, RB-COM-002). */
final class ReglerNotification
{
    use EnregistreAvecAudit, RefuseOperation;

    public function executer(User $auteur, Declencheur $evenement, Destinataire $destinataire, bool $actif, Canal $canal = Canal::Interne): ParametreNotification
    {
        Autorisation::exigerPartout($auteur, 'notifications.configurer');

        if ($actif && $canal !== Canal::Interne) {
            $this->refuser('canal', 'Le courriel et le SMS ne sont pas encore disponibles.');
        }

        $parametre = ParametreNotification::query()->firstOrNew(['declencheur' => $evenement, 'destinataire' => $destinataire, 'canal' => $canal]);
        $this->enregistrer($auteur, $parametre, ['actif' => $actif], 'notifications.configurer');

        return $parametre;
    }
}
