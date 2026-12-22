<?php

namespace App\Enums;

/** Série ou filière. */
enum NatureSerie: string
{
    case Serie = 'serie';
    case Filiere = 'filiere';

    public function libelle(): string
    {
        return match ($this) {
            self::Serie => 'Série',
            self::Filiere => 'Filière',
        };
    }
}
