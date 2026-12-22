<?php

namespace App\Enums;

/** Nature d'un remplacement (RB-ENS-004). */
enum NatureRemplacement: string
{
    case Temporaire = 'temporaire';
    case Definitif = 'definitif';

    public function libelle(): string
    {
        return match ($this) {
            self::Temporaire => 'Temporaire',
            self::Definitif => 'Définitif',
        };
    }
}
