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
}
