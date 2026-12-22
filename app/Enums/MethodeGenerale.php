<?php

namespace App\Enums;

/** Méthode de moyenne générale (RB-CAL-004, RB-CAL-005). */
enum MethodeGenerale: string
{
    case PonderationDirecte = 'ponderation_directe';
    case ParMatiere = 'par_matiere';

    public function libelle(): string
    {
        return match ($this) {
            self::PonderationDirecte => 'Pondération directe',
            self::ParMatiere => 'Par matière',
        };
    }
}
