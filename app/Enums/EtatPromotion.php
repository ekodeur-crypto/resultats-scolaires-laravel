<?php

namespace App\Enums;

/**
 * État d'une classe pour les promotions de fin d'année : seules les classes dont les décisions finales sont validées sont incluses.
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatPromotion: string
{
    case DecisionsValidees = 'decisions_validees';
    case DeliberationEnAttente = 'deliberation_en_attente';

    public function libelle(): string
    {
        return match ($this) {
            self::DecisionsValidees => 'Décisions validées',
            self::DeliberationEnAttente => 'Délibération en attente',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::DecisionsValidees => 'succes',
            self::DeliberationEnAttente => 'alerte',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::DecisionsValidees => 'check-circle',
            self::DeliberationEnAttente => 'alert',
        };
    }
}
