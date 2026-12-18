<?php

namespace App\Enums;

/**
 * État d'une année scolaire. Une année clôturée reste consultable mais n'est plus modifiable ; ses résultats, bulletins et décisions sont conservés (règles § 3).
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatAnnee: string
{
    case Active = 'active';
    case Cloturee = 'cloturee';

    public function libelle(): string
    {
        return match ($this) {
            self::Active => 'Année active',
            self::Cloturee => 'Clôturée',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::Active => 'succes',
            self::Cloturee => 'verrouille',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::Active => 'check-circle',
            self::Cloturee => 'lock',
        };
    }
}
