<?php

namespace App\Enums;

/**
 * Niveau d'un contrôle avant la clôture d'une année : un point bloquant empêche la clôture, un avertissement doit seulement être lu.
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum NiveauControle: string
{
    case Bloquant = 'bloquant';
    case Avertissement = 'avertissement';

    public function libelle(): string
    {
        return match ($this) {
            self::Bloquant => 'Bloquant',
            self::Avertissement => 'Avertissement',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::Bloquant => 'danger',
            self::Avertissement => 'alerte',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::Bloquant => 'alert',
            self::Avertissement => 'alert',
        };
    }
}
