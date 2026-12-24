<?php

namespace App\Enums;

/** Bloc que l'école place sur son bulletin (F-DOC-001, décision 0017). */
enum TypeBloc: string
{
    case Entete = 'entete';
    case Titre = 'titre';
    case Eleve = 'eleve';
    case Notes = 'notes';
    case VieScolaire = 'vie_scolaire';
    case Moyenne = 'moyenne';
    case Classe = 'classe';
    case Distinctions = 'distinctions';
    case Observations = 'observations';
    case Periodes = 'periodes';
    case Signatures = 'signatures';
    case Texte = 'texte';

    public function libelle(): string
    {
        return match ($this) {
            self::Entete => 'En-tête',
            self::Titre => 'Titre du bulletin',
            self::Eleve => 'Élève',
            self::Notes => 'Tableau des notes',
            self::VieScolaire => 'Retards, absences, punitions',
            self::Moyenne => 'Moyenne, rang et mention',
            self::Classe => 'Résultats de la classe',
            self::Distinctions => 'Félicitations et avertissements',
            self::Observations => 'Observations et décision',
            self::Periodes => 'Autres périodes et moyenne annuelle',
            self::Signatures => 'Signatures',
            self::Texte => 'Texte libre',
        };
    }

    /** @return array{titre?: string, texte?: string} textes que l'école peut changer, avec leur libellé dans l'éditeur */
    public function champs(): array
    {
        return match ($this) {
            self::Entete => ['titre' => 'Texte de droite', 'texte' => 'Texte du haut'],
            self::VieScolaire, self::Moyenne, self::Classe, self::Distinctions, self::Observations, self::Periodes => ['titre' => 'Titre du bloc'],
            self::Signatures => ['titre' => 'Signataire de gauche'],
            self::Texte => ['texte' => 'Texte'],
            default => [],
        };
    }
}
