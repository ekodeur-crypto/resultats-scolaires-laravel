<?php

namespace App\Enums;

/** Conséquence d'une absence, d'une dispense ou d'un non-évalué sur le calcul (RB-NOT-006, RB-CAL-007). */
enum RegleStatut: string
{
    case ExclureDuCalcul = 'exclure_du_calcul';
    case CompterZero = 'compter_zero';
    case Bloquer = 'bloquer';

    public function libelle(): string
    {
        return match ($this) {
            self::ExclureDuCalcul => 'Exclure du calcul',
            self::CompterZero => 'Compter zéro',
            self::Bloquer => 'Bloquer le calcul',
        };
    }
}
