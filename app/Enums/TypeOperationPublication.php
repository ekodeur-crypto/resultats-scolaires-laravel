<?php

namespace App\Enums;

/** Ce qui arrive à une publication : l’historique ne se modifie pas (RB-PUB-004, F-PUB-007). */
enum TypeOperationPublication: string
{
    case Publiee = 'publiee';
    case Suspendue = 'suspendue';
    case Reprise = 'reprise';
    case Retiree = 'retiree';

    public function libelle(): string
    {
        return match ($this) {
            self::Publiee => 'Publiée',
            self::Suspendue => 'Suspendue',
            self::Reprise => 'Reprise',
            self::Retiree => 'Retirée',
        };
    }
}
