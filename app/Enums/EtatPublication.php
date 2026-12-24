<?php

namespace App\Enums;

/**
 * État d'une publication de résultats. Un retrait ne supprime jamais les résultats ni les versions (règles § 3).
 */
enum EtatPublication: string
{
    case Publiee = 'publiee';
    case Suspendue = 'suspendue';
    case Retiree = 'retiree';

    public function libelle(): string
    {
        return match ($this) {
            self::Publiee => 'Publiée',
            self::Suspendue => 'Suspendue',
            self::Retiree => 'Retirée',
        };
    }

    public function etat(): string
    {
        return match ($this) {
            self::Publiee => 'succes',
            self::Suspendue => 'alerte',
            self::Retiree => 'neutre',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Publiee => 'check-circle',
            self::Suspendue => 'alert',
            self::Retiree => 'lock',
        };
    }
}
