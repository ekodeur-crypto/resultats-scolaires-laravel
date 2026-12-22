<?php

namespace App\Enums;

/** Statut d'une version de profil administratif (RB-ADM-005). */
enum StatutVersion: string
{
    case Brouillon = 'brouillon';
    case Appliquee = 'appliquee';
    case Remplacee = 'remplacee';

    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Appliquee => 'Appliquée',
            self::Remplacee => 'Remplacée',
        };
    }
}
