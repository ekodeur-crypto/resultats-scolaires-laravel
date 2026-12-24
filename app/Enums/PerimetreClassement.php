<?php

namespace App\Enums;

/** Élèves comparés entre eux (F-CAL-006). La série se compare dans un même niveau. */
enum PerimetreClassement: string
{
    case Classe = 'classe';
    case Niveau = 'niveau';
    case Serie = 'serie';

    public function libelle(): string
    {
        return match ($this) {
            self::Classe => 'Classe',
            self::Niveau => 'Niveau',
            self::Serie => 'Série',
        };
    }
}
