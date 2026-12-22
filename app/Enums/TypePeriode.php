<?php

namespace App\Enums;

/** Découpage de l'année scolaire. */
enum TypePeriode: string
{
    case Trimestre = 'trimestre';
    case Semestre = 'semestre';

    public function libelle(): string
    {
        return match ($this) {
            self::Trimestre => 'Trimestre',
            self::Semestre => 'Semestre',
        };
    }
}
