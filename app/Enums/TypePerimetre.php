<?php

namespace App\Enums;

/** Type de cible d'un périmètre (MP-001 § 5.1). */
enum TypePerimetre: string
{
    case Etablissement = 'etablissement';
    case Annee = 'annee';
    case Niveau = 'niveau';
    case Serie = 'serie';
    case Classe = 'classe';
    case Matiere = 'matiere';
    case Examen = 'examen';
    case Eleve = 'eleve';

    public function libelle(): string
    {
        return match ($this) {
            self::Etablissement => 'Établissement',
            self::Annee => 'Année scolaire',
            self::Niveau => 'Niveau',
            self::Serie => 'Série ou filière',
            self::Classe => 'Classe',
            self::Matiere => 'Matière',
            self::Examen => 'Examen',
            self::Eleve => 'Élève',
        };
    }
}
