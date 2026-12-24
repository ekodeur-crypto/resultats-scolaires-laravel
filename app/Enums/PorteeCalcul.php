<?php

namespace App\Enums;

/** Ce que résume un calcul (F-CAL-008). */
enum PorteeCalcul: string
{
    case Examen = 'examen';
    case Periode = 'periode';
    case Annee = 'annee';

    public function libelle(): string
    {
        return match ($this) {
            self::Examen => 'Examen',
            self::Periode => 'Période',
            self::Annee => 'Année',
        };
    }
}
