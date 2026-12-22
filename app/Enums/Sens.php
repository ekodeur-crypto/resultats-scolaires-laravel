<?php

namespace App\Enums;

/** Sens d'un critère de départage (RB-CAL-014). */
enum Sens: string
{
    case Croissant = 'croissant';
    case Decroissant = 'decroissant';

    public function libelle(): string
    {
        return match ($this) {
            self::Croissant => 'Croissant',
            self::Decroissant => 'Décroissant',
        };
    }
}
