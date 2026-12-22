<?php

namespace App\Enums;

/** Statut d'une affectation (RB-ENS-006). */
enum StatutAffectation: string
{
    case Active = 'active';
    case Terminee = 'terminee';

    public function libelle(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Terminee => 'Terminée',
        };
    }
}
