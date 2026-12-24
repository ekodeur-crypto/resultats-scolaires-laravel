<?php

namespace App\Enums;

/** Comparaison d’une mesure avec la valeur configurée. */
enum Comparaison: string
{
    case AuMoins = 'au_moins';
    case PlusQue = 'plus_que';
    case AuPlus = 'au_plus';
    case MoinsQue = 'moins_que';
    case Egal = 'egal';

    public function libelle(): string
    {
        return match ($this) {
            self::AuMoins => 'au moins',
            self::PlusQue => 'plus que',
            self::AuPlus => 'au plus',
            self::MoinsQue => 'moins que',
            self::Egal => 'égal à',
        };
    }
}
