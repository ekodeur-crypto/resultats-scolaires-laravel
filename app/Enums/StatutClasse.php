<?php

namespace App\Enums;

/** Statut d'une classe ouverte pour une année. */
enum StatutClasse: string
{
    case Ouverte = 'ouverte';
    case Fermee = 'fermee';

    public function libelle(): string
    {
        return match ($this) {
            self::Ouverte => 'Ouverte',
            self::Fermee => 'Fermée',
        };
    }
}
