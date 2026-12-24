<?php

namespace App\Enums;

/** Opérations précédées d'une sauvegarde (RB-SAU-002, décision 0016, V4). */
enum OperationCritique: string
{
    case Cloture = 'cloture';
    case Restauration = 'restauration';
    case ActivationAnnee = 'activation_annee';
    case ValidationDecisions = 'validation_decisions';

    /** Toujours sauvegardée, quel que soit le réglage de l'école. */
    public function obligatoire(): bool
    {
        return $this === self::Cloture || $this === self::Restauration;
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Cloture => 'Clôture d’une année',
            self::Restauration => 'Restauration',
            self::ActivationAnnee => 'Activation d’une année',
            self::ValidationDecisions => 'Validation des décisions',
        };
    }
}
