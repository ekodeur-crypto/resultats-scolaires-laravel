<?php

namespace App\Enums;

/**
 * État d'un dossier élève (maquette Élèves) : inscrit, ou dossier incomplet (pièces manquantes).
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatEleve: string
{
    case Inscrit = 'inscrit';
    case DossierIncomplet = 'dossier_incomplet';

    public function libelle(): string
    {
        return match ($this) {
            self::Inscrit => 'Inscrit',
            self::DossierIncomplet => 'Dossier incomplet',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::Inscrit => 'succes',
            self::DossierIncomplet => 'alerte',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::Inscrit => 'check-circle',
            self::DossierIncomplet => 'alert',
        };
    }
}
