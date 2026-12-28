<?php

namespace App\Enums;

/** Vie d’un examen (décision 0010). Clos et annulé sont définitifs. */
enum StatutExamen: string
{
    case Brouillon = 'brouillon';
    case Valide = 'valide';
    case Ouvert = 'ouvert';
    case Clos = 'clos';
    case Annule = 'annule';

    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Valide => 'Validé',
            self::Ouvert => 'Ouvert',
            self::Clos => 'Clos',
            self::Annule => 'Annulé',
        };
    }


    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::Brouillon => 'neutre',
            self::Valide => 'info',
            self::Ouvert => 'succes',
            self::Clos => 'verrouille',
            self::Annule => 'danger',
        };
    }

    /** Icône de <x-ui.icon>. */
    public function icone(): string
    {
        return match ($this) {
            self::Brouillon => 'pencil',
            self::Valide => 'check-circle',
            self::Ouvert => 'clock',
            self::Clos => 'lock',
            self::Annule => 'alert',
        };
    }
}
