<?php

namespace App\Enums;

/**
 * Cycle de vie d'un examen : brouillon → en cours → clos. Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatExamen: string
{
    case Brouillon = 'brouillon';
    case EnCours = 'en_cours';
    case Clos = 'clos';

    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::EnCours => 'En cours',
            self::Clos => 'Clos',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::Brouillon => 'neutre',
            self::EnCours => 'info',
            self::Clos => 'succes',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::Brouillon => 'pencil',
            self::EnCours => 'clock',
            self::Clos => 'check-circle',
        };
    }
}
