<?php

namespace App\Enums;

/**
 * État de l'envoi d'une notification (RB-COM-004, maquette « Historique des notifications »).
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatEnvoi: string
{
    case EnAttente = 'en_attente';
    case Envoyee = 'envoyee';
    case Remise = 'remise';
    case Echec = 'echec';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Envoyee => 'Envoyée',
            self::Remise => 'Remise',
            self::Echec => 'Échec',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::EnAttente => 'neutre',
            self::Envoyee, self::Remise => 'succes',
            self::Echec => 'alerte',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::EnAttente => 'clock',
            self::Envoyee, self::Remise => 'check-circle',
            self::Echec => 'alert',
        };
    }
}
