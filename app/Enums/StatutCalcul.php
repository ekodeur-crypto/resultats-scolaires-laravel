<?php

namespace App\Enums;

/** Vie d’un calcul. Une version officielle n’est remplacée que par une autre version validée (RB-CAL-012). */
enum StatutCalcul: string
{
    case Provisoire = 'provisoire';
    case Valide = 'valide';
    case Remplace = 'remplace';

    public function libelle(): string
    {
        return match ($this) {
            self::Provisoire => 'Provisoire',
            self::Valide => 'Validé',
            self::Remplace => 'Remplacé',
        };
    }
}
