<?php

namespace App\Enums;

/** Statut d'un changement de classe (RB-ELE-007). */
enum StatutChangement: string
{
    case Demande = 'demande';
    case Validee = 'validee';
    case Refusee = 'refusee';
    case Annulee = 'annulee';

    public function libelle(): string
    {
        return match ($this) {
            self::Demande => 'Demandé',
            self::Validee => 'Validé',
            self::Refusee => 'Refusé',
            self::Annulee => 'Annulé',
        };
    }
}
