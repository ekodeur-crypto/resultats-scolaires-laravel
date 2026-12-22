<?php

namespace App\Enums;

/** Nature d'un résultat antérieur importé (RB-ELE-008). */
enum NatureResultat: string
{
    case Note = 'note';
    case MoyenneMatiere = 'moyenne_matiere';
    case MoyenneGenerale = 'moyenne_generale';

    public function libelle(): string
    {
        return match ($this) {
            self::Note => 'Note',
            self::MoyenneMatiere => 'Moyenne de matière',
            self::MoyenneGenerale => 'Moyenne générale',
        };
    }
}
