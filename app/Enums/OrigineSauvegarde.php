<?php

namespace App\Enums;

/** Ce qui a déclenché une sauvegarde (F-SAU-001, F-SAU-002). */
enum OrigineSauvegarde: string
{
    case Automatique = 'automatique';
    case Manuelle = 'manuelle';
    case AvantOperation = 'avant_operation';

    public function libelle(): string
    {
        return match ($this) {
            self::Automatique => 'Automatique',
            self::Manuelle => 'Manuelle',
            self::AvantOperation => 'Avant une opération',
        };
    }
}
