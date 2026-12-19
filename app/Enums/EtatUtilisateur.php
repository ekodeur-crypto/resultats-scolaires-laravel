<?php

namespace App\Enums;

/**
 * État d'un compte utilisateur (maquette « Accès »). Un compte désactivé ne se supprime jamais :
 * ses actions passées restent attribuées à leur auteur (règles § 3).
 * Correspondance couleur : DESIGN.md § 2.4.
 */
enum EtatUtilisateur: string
{
    case Actif = 'actif';
    case Desactive = 'desactive';

    public function libelle(): string
    {
        return match ($this) {
            self::Actif => 'Actif',
            self::Desactive => 'Désactivé',
        };
    }

    /** Variante de <x-ui.badge>. */
    public function etat(): string
    {
        return match ($this) {
            self::Actif => 'succes',
            self::Desactive => 'neutre',
        };
    }

    /** Icône de <x-ui.icon> : le statut ne repose jamais sur la couleur seule. */
    public function icone(): string
    {
        return match ($this) {
            self::Actif => 'check-circle',
            self::Desactive => 'lock',
        };
    }
}
