<?php

namespace App\Enums;

/**
 * État des décisions de délibération d'une classe : à valider par le proviseur, puis validées.
 * La décision finale revient au proviseur ; la proposition automatique n'est qu'une recommandation.
 */
enum EtatDecisions: string
{
    case AValider = 'a_valider';
    case Validee = 'validee';

    public function libelle(): string
    {
        return match ($this) {
            self::AValider => 'À valider',
            self::Validee => 'Validée',
        };
    }

    public function etat(): string
    {
        return match ($this) {
            self::AValider => 'info',
            self::Validee => 'succes',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::AValider => 'clock',
            self::Validee => 'check-circle',
        };
    }
}
