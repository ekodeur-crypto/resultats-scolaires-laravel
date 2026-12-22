<?php

namespace App\Enums;

/** Lien entre un responsable et un élève. */
enum LienParental: string
{
    case Pere = 'pere';
    case Mere = 'mere';
    case Tuteur = 'tuteur';
    case Autre = 'autre';

    public function libelle(): string
    {
        return match ($this) {
            self::Pere => 'Père',
            self::Mere => 'Mère',
            self::Tuteur => 'Tuteur',
            self::Autre => 'Autre',
        };
    }
}
