<?php

namespace App\Enums;

/**
 * État de l'envoi d'une notification automatique (maquette « Historique des notifications »).
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatEnvoi: string
{
    case Envoyee = 'envoyee';
    case Echec = 'echec';

    public function libelle(): string
    {
        return match ($this) {
            self::Envoyee => 'Envoyée',
            self::Echec => 'Échec',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::Envoyee => 'succes',
            self::Echec => 'alerte',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::Envoyee => 'check-circle',
            self::Echec => 'alert',
        };
    }
}
