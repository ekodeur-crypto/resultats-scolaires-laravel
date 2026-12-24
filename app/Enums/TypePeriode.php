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

    /** Nombre de périodes de ce type dans une année. */
    public function nombre(): int
    {
        return match ($this) {
            self::Trimestre => 3,
            self::Semestre => 2,
        };
    }
}
