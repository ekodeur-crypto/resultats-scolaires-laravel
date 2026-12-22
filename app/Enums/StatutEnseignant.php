<?php

namespace App\Enums;

/** Statut d'un enseignant. */
enum StatutEnseignant: string
{
    case Actif = 'actif';
    case Inactif = 'inactif';

    public function libelle(): string
    {
        return match ($this) {
            self::Actif => 'Actif',
            self::Inactif => 'Inactif',
        };
    }
}
