<?php

namespace App\Enums;

/** Statut d'une association parent-élève : seule une association active donne accès (RB-PAR-001). */
enum StatutAssociation: string
{
    case Active = 'active';
    case Retiree = 'retiree';

    public function libelle(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Retiree => 'Retirée',
        };
    }
}
