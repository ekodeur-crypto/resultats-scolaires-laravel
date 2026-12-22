<?php

namespace App\Enums;

/** Note retenue après un rattrapage (F-EXA-005, RB-EXA-006). */
enum RegleRattrapage: string
{
    case MeilleureNote = 'meilleure_note';
    case DerniereNote = 'derniere_note';
    case Remplacement = 'remplacement';

    public function libelle(): string
    {
        return match ($this) {
            self::MeilleureNote => 'Meilleure note',
            self::DerniereNote => 'Dernière note',
            self::Remplacement => 'Remplacement de la note initiale',
        };
    }
}
