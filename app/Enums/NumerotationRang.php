<?php

namespace App\Enums;

/** Numérotation des rangs après des ex æquo (RB-CAL-015). */
enum NumerotationRang: string
{
    case Standard = 'standard';
    case Dense = 'dense';

    public function libelle(): string
    {
        return match ($this) {
            self::Standard => 'Standard (1, 1, 3)',
            self::Dense => 'Dense (1, 1, 2)',
        };
    }
}
