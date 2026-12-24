<?php

namespace App\Enums;

/** Ce que la plateforme sait mesurer dans une règle. Aucun seuil ici : ils se configurent (décision 0013). */
enum MesureProgression: string
{
    case MoyenneAnnee = 'moyenne_annee';
    case MoyennePeriode = 'moyenne_periode';
    case MoyenneMatiere = 'moyenne_matiere';
    case MatieresSous = 'matieres_sous';
    case Rang = 'rang';
    case AbsencesInjustifiees = 'absences_injustifiees';
    case NiveauDejaFait = 'niveau_deja_fait';
    case AnneeIncomplete = 'annee_incomplete';

    public function libelle(): string
    {
        return match ($this) {
            self::MoyenneAnnee => 'Moyenne de l’année',
            self::MoyennePeriode => 'Moyenne d’une période',
            self::MoyenneMatiere => 'Moyenne d’une matière',
            self::MatieresSous => 'Nombre de matières sous une moyenne',
            self::Rang => 'Rang dans la classe',
            self::AbsencesInjustifiees => 'Absences injustifiées aux épreuves',
            self::NiveauDejaFait => 'Nombre de fois où l’élève a déjà fait ce niveau',
            self::AnneeIncomplete => 'Année incomplète',
        };
    }
}
