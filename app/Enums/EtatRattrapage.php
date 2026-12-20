<?php

namespace App\Enums;

/**
 * État d'un rattrapage : prévu, puis note saisie (maquette « Rattrapage »).
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatRattrapage: string
{
    case RattrapagePrevu = 'rattrapage_prevu';
    case NoteSaisie = 'note_saisie';

    public function libelle(): string
    {
        return match ($this) {
            self::RattrapagePrevu => 'Rattrapage prévu',
            self::NoteSaisie => 'Note saisie',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::RattrapagePrevu => 'info',
            self::NoteSaisie => 'succes',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::RattrapagePrevu => 'clock',
            self::NoteSaisie => 'check-circle',
        };
    }
}
