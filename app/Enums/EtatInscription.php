<?php

namespace App\Enums;

/**
 * État d'une demande d'inscription (maquette Inscriptions). Une inscription validée crée le dossier élève ; un dossier incomplet reste en attente jusqu'aux pièces manquantes.
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatInscription: string
{
    case EnAttente = 'en_attente';
    case PiecesManquantes = 'pieces_manquantes';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::PiecesManquantes => 'Pièces manquantes',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::EnAttente => 'info',
            self::PiecesManquantes => 'alerte',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::EnAttente => 'clock',
            self::PiecesManquantes => 'alert',
        };
    }
}
