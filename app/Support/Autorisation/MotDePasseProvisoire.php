<?php

namespace App\Support\Autorisation;

/** Mot de passe remis par l'administration, à changer à la première connexion (MCD Q2). */
final class MotDePasseProvisoire
{
    /** Sans les caractères que l'on confond en les recopiant (0/o, 1/l/i). */
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public static function generer(): string
    {
        $groupes = array_map(fn (): string => implode('', array_map(
            fn (): string => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)],
            range(1, 4),
        )), range(1, 3));

        return implode('-', $groupes);
    }
}
