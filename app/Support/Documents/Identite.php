<?php

namespace App\Support\Documents;

use App\Models\Etablissement;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Identité de l'établissement en tête des documents (RB-DOC-003). */
final class Identite
{
    private const COLONNES = ['nom', 'sigle', 'logo', 'adresse', 'telephone', 'courriel', 'chef_etablissement', 'couleur_principale'];

    /** @return array<string, ?string> */
    public static function lire(): array
    {
        return Etablissement::query()->first()?->only(self::COLONNES)
            ?? throw ValidationException::withMessages(['etablissement' => 'Enregistrez d’abord l’identité de l’établissement.']);
    }

    /** Logo intégré au document, en PNG ; null s'il manque : le document reste lisible sans lui. */
    public static function logo(?string $chemin): ?string
    {
        $octets = $chemin === null ? null : Storage::disk('public')->get($chemin);

        return $octets === null ? null : self::image($octets);
    }

    /** Image réduite à la taille utile : un bulletin l'emploie deux fois par page. */
    public static function image(string $octets): ?string
    {
        $image = @imagecreatefromstring($octets);

        if ($image === false) {
            return null;
        }

        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        if (max(imagesx($image), imagesy($image)) > 400) {
            $rapport = 400 / max(imagesx($image), imagesy($image));
            [$largeur, $hauteur] = [(int) (imagesx($image) * $rapport), (int) (imagesy($image) * $rapport)];
            $petite = imagecreatetruecolor($largeur, $hauteur);
            imagealphablending($petite, false);
            imagesavealpha($petite, true);
            imagecopyresampled($petite, $image, 0, 0, 0, 0, $largeur, $hauteur, imagesx($image), imagesy($image));
            $image = $petite;
        }

        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }

    /** Une couleur vient de la configuration : seule une valeur hexadécimale entre dans le style. */
    public static function couleur(?string $couleur): string
    {
        return preg_match('/^#[0-9a-f]{6}$/iD', (string) $couleur) === 1 ? (string) $couleur : '#111827';
    }
}
