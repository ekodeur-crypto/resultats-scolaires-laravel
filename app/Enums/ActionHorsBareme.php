<?php

namespace App\Enums;

/** Traitement d'une note hors barème (RB-NOT-001). */
enum ActionHorsBareme: string
{
    case Refuser = 'refuser';
    case Signaler = 'signaler';

    public function libelle(): string
    {
        return match ($this) {
            self::Refuser => 'Refuser',
            self::Signaler => 'Signaler',
        };
    }
}
