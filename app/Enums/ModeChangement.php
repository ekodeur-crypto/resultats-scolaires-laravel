<?php

namespace App\Enums;

/** Origine d'un changement de classe (F-ELE-006). */
enum ModeChangement: string
{
    case Direct = 'direct';
    case SurDemande = 'sur_demande';

    public function libelle(): string
    {
        return match ($this) {
            self::Direct => 'Direct',
            self::SurDemande => 'Sur demande',
        };
    }
}
