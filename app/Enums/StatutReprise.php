<?php

namespace App\Enums;

/** Statut d'une reprise de configuration (RB-ANN-003). */
enum StatutReprise: string
{
    case Preparee = 'preparee';
    case Validee = 'validee';
    case Annulee = 'annulee';

    public function libelle(): string
    {
        return match ($this) {
            self::Preparee => 'Préparée',
            self::Validee => 'Validée',
            self::Annulee => 'Annulée',
        };
    }
}
