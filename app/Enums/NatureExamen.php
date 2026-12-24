<?php

namespace App\Enums;

/** Ce qu'un examen apporte à la moyenne d'une matière : une note de classe ou une composition (décision 0017). */
enum NatureExamen: string
{
    case Classe = 'classe';
    case Composition = 'composition';

    public function libelle(): string
    {
        return match ($this) {
            self::Classe => 'Note de classe',
            self::Composition => 'Composition',
        };
    }
}
