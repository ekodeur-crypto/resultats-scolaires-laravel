<?php

namespace App\Enums;

/** État d'une délégation, toujours calculé à partir des dates et jamais stocké (SEC-008). */
enum EtatDelegation: string
{
    case AVenir = 'a_venir';
    case Active = 'active';
    case Expiree = 'expiree';
    case Revoquee = 'revoquee';

    public function libelle(): string
    {
        return match ($this) {
            self::AVenir => 'À venir',
            self::Active => 'Active',
            self::Expiree => 'Expirée',
            self::Revoquee => 'Révoquée',
        };
    }
}
