<?php

namespace App\Enums;

/** Sexe porté au dossier de l'élève. */
enum Sexe: string
{
    case Masculin = 'M';
    case Feminin = 'F';

    public function libelle(): string
    {
        return match ($this) {
            self::Masculin => 'Masculin',
            self::Feminin => 'Féminin',
        };
    }
}
