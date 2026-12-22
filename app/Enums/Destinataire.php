<?php

namespace App\Enums;

/** Destinataire d'une notification (RB-COM-002). */
enum Destinataire: string
{
    case Eleve = 'eleve';
    case Parent = 'parent';

    public function libelle(): string
    {
        return match ($this) {
            self::Eleve => 'Élève',
            self::Parent => 'Parent ou tuteur',
        };
    }
}
