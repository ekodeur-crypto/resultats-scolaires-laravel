<?php

namespace App\Support\Resultats;

/** Données lues en base pour un calcul. */
interface DonneesCalcul
{
    /** @return list<string> ce qui empêche de calculer ; vide : rien (RB-NOT-013, RB-CFG-004) */
    public function blocages(): array;

    public function baseCommune(): string;

    /** Change dès qu'une note, un coefficient ou une règle utilisée change (RB-CAL-012). */
    public function empreinte(): string;
}
