<?php

namespace App\Support\Documents;

/** Nombre d'un document : la valeur pour Excel, l'écriture française pour le papier. Aucun arrondi ici. */
final readonly class Nombre
{
    private function __construct(public string $valeur, public int $decimales) {}

    /** Valeur officielle, avec les décimales choisies par l'école : 12.7140 devient « 12,714 ». */
    public static function officiel(?string $valeur, int $decimales): ?self
    {
        if ($valeur === null) {
            return null;
        }

        [$entier, $reste] = explode('.', $valeur) + [1 => ''];

        return new self($decimales === 0 ? $entier : $entier.'.'.str_pad(substr($reste, 0, $decimales), $decimales, '0'), $decimales);
    }

    /** Note ou coefficient, sans zéro inutile : 14.00 devient « 14 », 14.50 devient « 14,5 ». */
    public static function simple(?string $valeur): ?self
    {
        if ($valeur === null) {
            return null;
        }

        $court = str_contains($valeur, '.') ? rtrim(rtrim($valeur, '0'), '.') : $valeur;

        return new self($court, strlen(explode('.', $court)[1] ?? ''));
    }

    public function __toString(): string
    {
        return str_replace('.', ',', $this->valeur);
    }
}
