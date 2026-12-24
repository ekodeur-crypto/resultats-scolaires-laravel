<?php

namespace App\Enums;

/** Demande de correction d’une note publiée (RB-PUB-007). */
enum StatutDemandeCorrection: string
{
    case Ouverte = 'ouverte';
    case Acceptee = 'acceptee';
    case Refusee = 'refusee';

    public function libelle(): string
    {
        return match ($this) {
            self::Ouverte => 'En attente',
            self::Acceptee => 'Acceptée',
            self::Refusee => 'Refusée',
        };
    }
}
