<?php

namespace App\Enums;

/** Présentation d'une valeur officielle (RB-CAL-009, RB-CAL-010). */
enum ModePresentation: string
{
    case Arrondi = 'arrondi';
    case Troncature = 'troncature';

    public function libelle(): string
    {
        return match ($this) {
            self::Arrondi => 'Arrondi',
            self::Troncature => 'Troncature',
        };
    }
}
