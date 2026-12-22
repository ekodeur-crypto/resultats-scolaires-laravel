<?php

namespace App\Enums;

/** Nature d’une épreuve (F-EXA-003). */
enum NatureEpreuve: string
{
    case Ecrit = 'ecrit';
    case Oral = 'oral';
    case Pratique = 'pratique';

    public function libelle(): string
    {
        return match ($this) {
            self::Ecrit => 'Écrit',
            self::Oral => 'Oral',
            self::Pratique => 'Pratique',
        };
    }
}
