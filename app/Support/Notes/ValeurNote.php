<?php

namespace App\Support\Notes;

use App\Enums\ActionHorsBareme;
use App\Models\Epreuve;

/** Contrôle une note écrite par une personne, en centièmes entiers : jamais de float (F-NOT-002, RB-NOT-001, règles § 4). */
final readonly class ValeurNote
{
    private function __construct(public ?string $valeur, public bool $horsBareme = false, public ?string $erreur = null) {}

    public static function lire(string $saisie, Epreuve $epreuve, ActionHorsBareme $horsBareme): self
    {
        if (preg_match('/^(\d{1,3})(?:[.,](\d{1,2}))?$/D', trim($saisie), $parties) !== 1) {
            return new self(null, erreur: 'Écrivez un nombre avec deux décimales au plus, par exemple 12,5.');
        }

        $note = self::centiemes($parties[1], $parties[2] ?? '');
        [$mini, $maxi] = [self::depuis($epreuve->note_minimale), self::depuis($epreuve->note_maximale)];
        $dehors = $note < $mini || $note > $maxi;

        if ($dehors && $horsBareme === ActionHorsBareme::Refuser) {
            return new self(null, erreur: 'La note va de '.self::affichage($mini).' à '.self::affichage($maxi).'.');
        }

        $pas = $epreuve->pas === null ? null : self::depuis($epreuve->pas);

        if ($pas !== null && ($note - $mini) % $pas !== 0) {
            return new self(null, erreur: 'Cette épreuve se note de '.self::affichage($pas).' en '.self::affichage($pas).'.');
        }

        return new self(sprintf('%d.%02d', intdiv($note, 100), $note % 100), $dehors);
    }

    /** Vrai si cette valeur enregistrée sort du barème de l'épreuve. */
    public static function sort(string $valeur, Epreuve $epreuve): bool
    {
        $note = self::depuis($valeur);

        return $note < self::depuis($epreuve->note_minimale) || $note > self::depuis($epreuve->note_maximale);
    }

    private static function depuis(string $decimal): int
    {
        return self::centiemes(...explode('.', $decimal.(str_contains($decimal, '.') ? '' : '.')));
    }

    private static function centiemes(string $entiere, string $decimales): int
    {
        return (int) $entiere * 100 + (int) str_pad($decimales, 2, '0');
    }

    private static function affichage(int $centiemes): string
    {
        return rtrim(rtrim(sprintf('%d,%02d', intdiv($centiemes, 100), $centiemes % 100), '0'), ',');
    }
}
