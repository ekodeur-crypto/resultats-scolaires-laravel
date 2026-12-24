<?php

namespace App\Support\Sauvegardes;

use Generator;
use RuntimeException;

/**
 * Fichier de sauvegarde : des lignes compressées puis chiffrées par morceaux, sans jamais tout charger en mémoire.
 * Le chiffrement authentifie chaque morceau et la fin : un fichier modifié ou coupé est refusé (RB-SAU-004).
 */
final class Coffre
{
    private const ENTETE = "CS2A-SAUVEGARDE-1\n";

    private const MORCEAU = 65536;

    /** @param  iterable<string>  $lignes  sans retour à la ligne */
    public static function ecrire(string $chemin, iterable $lignes): void
    {
        $cle = self::cle();
        $sortie = fopen($chemin, 'wb') ?: throw new RuntimeException('Le fichier de sauvegarde ne peut pas être créé.');

        try {
            [$etat, $depart] = sodium_crypto_secretstream_xchacha20poly1305_init_push($cle);
            self::deposer($sortie, self::ENTETE.$depart);
            $compresseur = deflate_init(ZLIB_ENCODING_GZIP);
            $tampon = '';

            foreach ($lignes as $ligne) {
                $tampon .= deflate_add($compresseur, $ligne."\n", ZLIB_NO_FLUSH);

                while (strlen($tampon) >= self::MORCEAU) {
                    self::morceau($sortie, $etat, substr($tampon, 0, self::MORCEAU), SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
                    $tampon = substr($tampon, self::MORCEAU);
                }
            }

            $tampon .= deflate_add($compresseur, '', ZLIB_FINISH);
            self::morceau($sortie, $etat, $tampon, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
        } finally {
            fclose($sortie);
        }
    }

    /** @return Generator<int, string> */
    public static function lire(string $chemin): Generator
    {
        $cle = self::cle();
        $entree = fopen($chemin, 'rb') ?: throw new RuntimeException('Le fichier de sauvegarde ne s’ouvre pas.');

        try {
            if (fread($entree, strlen(self::ENTETE)) !== self::ENTETE) {
                throw new RuntimeException('Ce fichier n’est pas une sauvegarde de la plateforme.');
            }

            $depart = self::prendre($entree, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            $etat = sodium_crypto_secretstream_xchacha20poly1305_init_pull($depart, $cle);
            $detente = inflate_init(ZLIB_ENCODING_GZIP);
            $tampon = '';

            do {
                $taille = unpack('N', self::prendre($entree, 4))[1];

                if ($taille < SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES || $taille > 2 * self::MORCEAU) {
                    throw new RuntimeException('Le fichier de sauvegarde est abîmé.');
                }

                $ouvert = sodium_crypto_secretstream_xchacha20poly1305_pull($etat, self::prendre($entree, $taille));

                if ($ouvert === false) {
                    throw new RuntimeException('Le fichier de sauvegarde est abîmé, ou la clé n’est pas la bonne.');
                }

                [$clair, $marque] = $ouvert;
                $tampon .= inflate_add($detente, $clair);
                $lignes = explode("\n", $tampon);
                $tampon = array_pop($lignes);
                yield from $lignes;
            } while ($marque !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);

            if ($tampon !== '' || fread($entree, 1) !== '') {
                throw new RuntimeException('Le fichier de sauvegarde est abîmé.');
            }
        } finally {
            fclose($entree);
        }
    }

    private static function cle(): string
    {
        if (! function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push')) {
            throw new RuntimeException('L’extension PHP « sodium » manque sur ce serveur.');
        }

        $cle = base64_decode((string) config('sauvegardes.cle'), true);

        return $cle !== false && strlen($cle) === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES
            ? $cle
            : throw new RuntimeException('La clé des sauvegardes manque sur le serveur : lancez « php artisan sauvegardes:creer-cle ».');
    }

    /** @param  resource  $sortie */
    private static function morceau($sortie, string &$etat, string $clair, int $marque): void
    {
        $ferme = sodium_crypto_secretstream_xchacha20poly1305_push($etat, $clair, '', $marque);
        self::deposer($sortie, pack('N', strlen($ferme)).$ferme);
    }

    /** @param  resource  $sortie */
    private static function deposer($sortie, string $octets): void
    {
        if (@fwrite($sortie, $octets) !== strlen($octets)) {
            throw new RuntimeException('Le fichier de sauvegarde ne s’écrit pas : l’espace disque est peut-être plein.');
        }
    }

    /** @param  resource  $entree */
    private static function prendre($entree, int $taille): string
    {
        $octets = (string) stream_get_contents($entree, $taille);

        return strlen($octets) === $taille ? $octets : throw new RuntimeException('Le fichier de sauvegarde est incomplet.');
    }
}
