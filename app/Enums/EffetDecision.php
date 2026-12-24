<?php

namespace App\Enums;

/** Ce qu’une décision de l’école entraîne pour l’année suivante (F-DEL-006). Les décisions elles-mêmes se configurent. */
enum EffetDecision: string
{
    case NiveauSuivant = 'niveau_suivant';
    case MemeNiveau = 'meme_niveau';
    case Orientation = 'orientation';
    case Depart = 'depart';
    case Attente = 'attente';

    public function libelle(): string
    {
        return match ($this) {
            self::NiveauSuivant => 'Passe au niveau suivant',
            self::MemeNiveau => 'Reste au même niveau',
            self::Orientation => 'Va vers un niveau ou une série à choisir',
            self::Depart => 'Quitte l’établissement',
            self::Attente => 'Rien pour l’instant',
        };
    }
}
