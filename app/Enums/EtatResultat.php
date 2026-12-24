<?php

namespace App\Enums;

/** Moyenne calculée, bloquée par une donnée qui manque, ou sans aucune note à compter (RB-NOT-013). */
enum EtatResultat: string
{
    case Complet = 'complet';
    case Bloque = 'bloque';
    case SansNote = 'sans_note';

    public function libelle(): string
    {
        return match ($this) {
            self::Complet => 'Complet',
            self::Bloque => 'Bloqué',
            self::SansNote => 'Sans note',
        };
    }
}
