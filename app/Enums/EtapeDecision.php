<?php

namespace App\Enums;

/** Étapes gardées dans l’historique d’une décision (RB-DEL-004, RB-DEL-005, REC-018). */
enum EtapeDecision: string
{
    case PropositionAutomatique = 'proposition_automatique';
    case Proposition = 'proposition';
    case Reexamen = 'reexamen';
    case Validation = 'validation';
    case Modification = 'modification';

    public function libelle(): string
    {
        return match ($this) {
            self::PropositionAutomatique => 'Proposition automatique',
            self::Proposition => 'Proposition',
            self::Reexamen => 'Réexamen demandé',
            self::Validation => 'Validation',
            self::Modification => 'Modification après validation',
        };
    }
}
