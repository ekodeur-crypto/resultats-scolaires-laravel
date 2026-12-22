<?php

namespace App\Enums;

/** Participation à un examen : un retrait garde la ligne (F-EXA-004). */
enum StatutParticipation: string
{
    case Active = 'active';
    case Retiree = 'retiree';

    public function libelle(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Retiree => 'Retirée',
        };
    }
}
