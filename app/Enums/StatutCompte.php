<?php

namespace App\Enums;

/** Statut d'un compte (F-ADM-002, SEC-007) : jamais supprimé, seulement désactivé. */
enum StatutCompte: string
{
    case Actif = 'actif';
    case Desactive = 'desactive';
    case Suspendu = 'suspendu';

    public function libelle(): string
    {
        return match ($this) {
            self::Actif => 'Actif',
            self::Desactive => 'Désactivé',
            self::Suspendu => 'Suspendu',
        };
    }

    /** Variante de <x-ui.badge> (DESIGN.md § 2.4). */
    public function etat(): string
    {
        return match ($this) {
            self::Actif => 'succes',
            self::Desactive => 'neutre',
            self::Suspendu => 'alerte',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::Actif => 'check-circle',
            self::Desactive => 'lock',
            self::Suspendu => 'alert',
        };
    }
}
