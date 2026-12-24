<?php

namespace App\Enums;

/** Moyenne lue par les règles : celle qui s’affiche, ou la valeur exacte. */
enum ValeurComparee: string
{
    case Affichee = 'affichee';
    case Exacte = 'exacte';

    public function libelle(): string
    {
        return match ($this) {
            self::Affichee => 'Moyenne affichée',
            self::Exacte => 'Moyenne exacte',
        };
    }
}
