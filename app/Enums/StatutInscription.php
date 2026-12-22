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
}
