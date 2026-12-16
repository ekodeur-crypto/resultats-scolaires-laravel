<?php

namespace App\Enums;

/**
 * Statut d'un élève pour une note. Une note manquante n'est jamais comptée comme zéro (RB-NOT-004) ;
 * les statuts ci-dessous sont distincts d'une note manquante (RB-NOT-005).
 */
enum StatutNote: string
{
    case Present = 'present';
    case AbsenceJustifiee = 'absence_justifiee';
    case AbsenceInjustifiee = 'absence_injustifiee';
    case Dispense = 'dispense';
    case NonEvalue = 'non_evalue';
    case RattrapagePrevu = 'rattrapage_prevu';

    public function libelle(): string
    {
        return match ($this) {
            self::Present => 'Présent',
            self::AbsenceJustifiee => 'Absence justifiée',
            self::AbsenceInjustifiee => 'Absence injustifiée',
            self::Dispense => 'Dispensé',
            self::NonEvalue => 'Non évalué',
            self::RattrapagePrevu => 'Rattrapage prévu',
        };
    }

    /** Seul un élève présent reçoit une note. */
    public function accepteUneNote(): bool
    {
        return $this === self::Present;
    }
}
