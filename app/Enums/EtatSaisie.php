<?php

namespace App\Enums;

/**
 * Cycle d'une saisie de notes : en saisie → soumise au contrôle → validée → verrouillée.
 *
 * F-NOT-007. Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatSaisie: string
{
    case EnSaisie = 'saisie';
    case Soumise = 'soumise';
    case Validee = 'validee';
    case Verrouillee = 'verrouillee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnSaisie => 'En saisie',
            self::Soumise => 'Soumise',
            self::Validee => 'Validée',
            self::Verrouillee => 'Verrouillée',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::EnSaisie => 'neutre',
            self::Soumise => 'info',
            self::Validee => 'succes',
            self::Verrouillee => 'verrouille',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::EnSaisie => 'pencil',
            self::Soumise => 'clock',
            self::Validee => 'check-circle',
            self::Verrouillee => 'lock',
        };
    }
}
