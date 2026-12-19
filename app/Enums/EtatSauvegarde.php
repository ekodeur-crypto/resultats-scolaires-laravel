<?php

namespace App\Enums;

/**
 * État d'une sauvegarde (maquette « Sauvegardes »). Seule une sauvegarde réussie peut être restaurée.
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatSauvegarde: string
{
    case Reussie = 'reussie';
    case Echec = 'echec';

    public function libelle(): string
    {
        return match ($this) {
            self::Reussie => 'Réussie',
            self::Echec => 'Échec',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::Reussie => 'succes',
            self::Echec => 'danger',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::Reussie => 'check-circle',
            self::Echec => 'alert',
        };
    }
}
