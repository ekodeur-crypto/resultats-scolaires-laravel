<?php

namespace App\Enums;

/** Canal d'envoi d'une notification. */
enum Canal: string
{
    case Interne = 'interne';
    case Email = 'email';
    case Sms = 'sms';

    public function libelle(): string
    {
        return match ($this) {
            self::Interne => 'Dans la plateforme',
            self::Email => 'Courriel',
            self::Sms => 'SMS',
        };
    }
}
