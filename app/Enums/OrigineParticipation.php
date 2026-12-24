<?php

namespace App\Enums;

/** Comment un élève est entré dans l’examen (RB-EXA-004). */
enum OrigineParticipation: string
{
    case Automatique = 'automatique';
    case AjoutAutorise = 'ajout_autorise';

    public function libelle(): string
    {
        return match ($this) {
            self::Automatique => 'Automatique',
            self::AjoutAutorise => 'Ajout autorisé',
        };
    }
}
