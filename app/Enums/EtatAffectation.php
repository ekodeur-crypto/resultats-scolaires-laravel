<?php

namespace App\Enums;

/**
 * État d'une affectation classe × matière (maquette Affectations). Un enseignant ne saisit que les notes des classes et matières qui lui sont affectées (SEC-003).
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatAffectation: string
{
    case Affectee = 'affectee';
    case AAffecter = 'a_affecter';

    public function libelle(): string
    {
        return match ($this) {
            self::Affectee => 'Affectée',
            self::AAffecter => 'À affecter',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::Affectee => 'succes',
            self::AAffecter => 'alerte',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::Affectee => 'check-circle',
            self::AAffecter => 'alert',
        };
    }
}
