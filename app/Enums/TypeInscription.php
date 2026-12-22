<?php

namespace App\Enums;

/** Type d'inscription annuelle. */
enum TypeInscription: string
{
    case PremiereInscription = 'premiere_inscription';
    case Passage = 'passage';
    case Redoublement = 'redoublement';
    case Reinscription = 'reinscription';
    case AdmissionEnCours = 'admission_en_cours';

    public function libelle(): string
    {
        return match ($this) {
            self::PremiereInscription => 'Première inscription',
            self::Passage => 'Passage',
            self::Redoublement => 'Redoublement',
            self::Reinscription => 'Réinscription',
            self::AdmissionEnCours => 'Admission en cours d\'année',
        };
    }
}
