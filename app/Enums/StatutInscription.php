<?php

namespace App\Enums;

/** Statut d'une inscription annuelle (F-ELE-003, RB-ELE-004). */
enum StatutInscription: string
{
    case EnPreparation = 'en_preparation';
    case EnAttenteValidation = 'en_attente_validation';
    case Validee = 'validee';
    case Annulee = 'annulee';
    case Suspendue = 'suspendue';
    case Terminee = 'terminee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnPreparation => 'En préparation',
            self::EnAttenteValidation => 'En attente de validation',
            self::Validee => 'Validée',
            self::Annulee => 'Annulée',
            self::Suspendue => 'Suspendue',
            self::Terminee => 'Terminée',
        };
    }


    /** Variante de <x-ui.badge> (DESIGN.md § 2.4). */
    public function etat(): string
    {
        return match ($this) {
            self::EnPreparation, self::EnAttenteValidation => 'alerte',
            self::Validee => 'succes',
            self::Annulee, self::Suspendue => 'danger',
            self::Terminee => 'neutre',
        };
    }

    /** Icône de <x-ui.icon>. */
    public function icone(): string
    {
        return match ($this) {
            self::EnPreparation, self::EnAttenteValidation => 'clock',
            self::Validee => 'check-circle',
            self::Annulee, self::Suspendue => 'alert',
            self::Terminee => 'lock',
        };
    }
}
