<?php

namespace App\Enums;

/** Opération sur une année scolaire (RB-ANN-005, RB-ANN-006). */
enum TypeOperationAnnee: string
{
    case Activation = 'activation';
    case Cloture = 'cloture';
    case DemandeReouverture = 'demande_reouverture';
    case Reouverture = 'reouverture';

    public function libelle(): string
    {
        return match ($this) {
            self::Activation => 'Activation',
            self::Cloture => 'Clôture',
            self::DemandeReouverture => 'Demande de réouverture',
            self::Reouverture => 'Réouverture',
        };
    }
}
