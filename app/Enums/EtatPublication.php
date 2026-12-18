<?php

namespace App\Enums;

/**
 * État d'une publication de résultats. Un retrait ne supprime jamais les résultats ni les versions (règles § 3).
 */
enum EtatPublication: string
{
    case Publiee = 'publiee';
    case Suspendue = 'suspendue';

    public function libelle(): string
    {
        return match ($this) {
            self::Publiee => 'Publiée',
            self::Suspendue => 'Suspendue',
        };
    }

    public function etat(): string
    {
        return match ($this) {
            self::Publiee => 'succes',
            self::Suspendue => 'alerte',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Publiee => 'check-circle',
            self::Suspendue => 'alert',
        };
    }
}
