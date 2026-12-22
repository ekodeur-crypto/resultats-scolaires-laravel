<?php

namespace App\Enums;

/** Événement du journal des connexions. */
enum EvenementConnexion: string
{
    case ConnexionReussie = 'connexion_reussie';
    case Echec = 'echec';
    case Deconnexion = 'deconnexion';
    case MotDePasseReinitialise = 'mot_de_passe_reinitialise';
    case CompteBloque = 'compte_bloque';

    public function libelle(): string
    {
        return match ($this) {
            self::ConnexionReussie => 'Connexion réussie',
            self::Echec => 'Échec de connexion',
            self::Deconnexion => 'Déconnexion',
            self::MotDePasseReinitialise => 'Mot de passe réinitialisé',
            self::CompteBloque => 'Compte bloqué',
        };
    }
}
