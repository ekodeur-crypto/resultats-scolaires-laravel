<?php

namespace App\Enums;

/** Colonne du tableau des notes : l'école choisit lesquelles, leur ordre et leur titre (décision 0017). */
enum ColonneBulletin: string
{
    case Matiere = 'matiere';
    case Notes = 'notes';
    case MoyenneClasse = 'moyenne_classe';
    case Composition = 'composition';
    case Moyenne = 'moyenne';
    case Coefficient = 'coefficient';
    case Total = 'total';
    case Rang = 'rang';
    case Professeur = 'professeur';
    case Appreciation = 'appreciation';
    case Signature = 'signature';

    public function libelle(): string
    {
        return match ($this) {
            self::Matiere => 'Matières',
            self::Notes => 'Notes de classe',
            self::MoyenneClasse => 'Moy. de classe',
            self::Composition => 'Note de compo',
            self::Moyenne => 'Moy. gle',
            self::Coefficient => 'Coef',
            self::Total => 'Total',
            self::Rang => 'Rang',
            self::Professeur => 'Professeur',
            self::Appreciation => 'Observations',
            self::Signature => 'Signature',
        };
    }

    /** Part de la largeur du tableau, par rapport aux autres colonnes affichées. */
    public function largeur(): int
    {
        return match ($this) {
            self::Matiere => 18,
            self::Notes, self::Professeur => 15,
            self::Appreciation => 12,
            self::Signature => 11,
            self::Coefficient => 6,
            default => 8,
        };
    }

    public function estUnTexte(): bool
    {
        return in_array($this, [self::Matiere, self::Notes, self::Professeur, self::Appreciation], true);
    }
}
