<?php

namespace App\Enums;

/** Statut d'une année scolaire (F-ANN-003, F-ANN-005, F-ANN-006). */
enum StatutAnnee: string
{
    case EnPreparation = 'en_preparation';
    case Active = 'active';
    case Cloturee = 'cloturee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnPreparation => 'En préparation',
            self::Active => 'Active',
            self::Cloturee => 'Clôturée',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::EnPreparation => 'info',
            self::Active => 'succes',
            self::Cloturee => 'verrouille',
        };
    }

    /** Icône de <x-ui.icon>. */
    public function icone(): string
    {
        return match ($this) {
            self::EnPreparation => 'clock',
            self::Active => 'check-circle',
            self::Cloturee => 'lock',
        };
    }
}
