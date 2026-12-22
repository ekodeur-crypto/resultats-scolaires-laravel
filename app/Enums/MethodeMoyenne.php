<?php

namespace App\Enums;

/** Méthode de moyenne d'une matière (RB-CAL-002, RB-CAL-003). */
enum MethodeMoyenne: string
{
    case Simple = 'simple';
    case Ponderee = 'ponderee';

    public function libelle(): string
    {
        return match ($this) {
            self::Simple => 'Moyenne simple',
            self::Ponderee => 'Moyenne pondérée',
        };
    }
}
