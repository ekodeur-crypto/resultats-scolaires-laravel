<?php

namespace App\Enums;

/** Résultat d'une opération tracée au journal d'audit (RB-AUD-002). */
enum ResultatOperation: string
{
    case Reussi = 'reussi';
    case Refuse = 'refuse';
    case Echoue = 'echoue';

    public function libelle(): string
    {
        return match ($this) {
            self::Reussi => 'Réussi',
            self::Refuse => 'Refusé',
            self::Echoue => 'Échoué',
        };
    }
}
