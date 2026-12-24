<?php

namespace App\Enums;

/** Une décision n’est définitive qu’une fois validée (RB-DEL-006). */
enum StatutDecision: string
{
    case Proposee = 'proposee';
    case AReexaminer = 'a_reexaminer';
    case Validee = 'validee';

    public function libelle(): string
    {
        return match ($this) {
            self::Proposee => 'Proposée',
            self::AReexaminer => 'À réexaminer',
            self::Validee => 'Validée',
        };
    }
}
