<?php

namespace App\Support\Documents;

/** Moyenne en toutes lettres : « 17,53 » devient « dix-sept virgule cinquante-trois ». */
final class EnLettres
{
    private const PETITS = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];

    private const DIZAINES = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante', 8 => 'quatre-vingt'];

    /** @param  string  $nombre  écriture française ou décimale, jusqu'à 999 et quatre décimales */
    public static function ecrire(string $nombre): string
    {
        [$entier, $decimales] = explode('.', str_replace(',', '.', $nombre)) + [1 => ''];
        $texte = self::entier((int) $entier);

        if ((int) $decimales === 0) {
            return $texte;
        }

        // « 8,01 » se lit « huit virgule zéro un ».
        $zeros = strspn($decimales, '0');
        // Quatre décimales : deux par deux, « 12,3456 » se lit « trente-quatre cinquante-six ».
        $suite = strlen($decimales) - $zeros > 3
            ? self::entier((int) substr($decimales, 0, 2)).' '.self::suite(substr($decimales, 2))
            : str_repeat('zéro ', $zeros).self::entier((int) $decimales);

        return "{$texte} virgule {$suite}";
    }

    private static function suite(string $deux): string
    {
        return ($deux[0] === '0' ? 'zéro ' : '').self::entier((int) $deux);
    }

    private static function entier(int $n): string
    {
        if ($n < 20) {
            return self::PETITS[$n];
        }

        if ($n < 100) {
            $dizaine = intdiv($n, 10);
            // 70 et 90 se comptent sur 60 et 80.
            $base = in_array($dizaine, [7, 9], true) ? $dizaine - 1 : $dizaine;
            $reste = $n - $base * 10;

            return match (true) {
                $n === 80 => 'quatre-vingts',
                $reste === 0 => self::DIZAINES[$base],
                in_array($reste, [1, 11], true) && $base !== 8 => self::DIZAINES[$base].' et '.self::PETITS[$reste],
                default => self::DIZAINES[$base].'-'.self::PETITS[$reste],
            };
        }

        [$centaines, $reste] = [intdiv($n, 100), $n % 100];
        $cent = $centaines === 1 ? 'cent' : self::PETITS[$centaines].' cent'.($reste === 0 ? 's' : '');

        return $reste === 0 ? $cent : $cent.' '.self::entier($reste);
    }
}
