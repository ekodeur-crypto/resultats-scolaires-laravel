<?php

namespace App\Support;

use App\Enums\EtatExamen;

/**
 * DONNÉES DE MAQUETTE des examens (maquettes 26 à 28) — à supprimer avec les vrais modèles (lots 2 à 4).
 * Les listes de règles (absences, rattrapage) ne contiennent que les valeurs vues sur la maquette :
 * les options réelles viendront de RM-001 (voir ETAT.md).
 */
final class DonneesDemoExamens
{
    /** @return list<array<string, mixed>> */
    public static function examens(): array
    {
        return [
            ['slug' => 'examen-trimestriel-t1', 'nom' => 'Examen trimestriel', 'periode' => 't1', 'classes' => '6 classes', 'dates' => '24 nov. – 5 déc. 2026', 'etat' => EtatExamen::EnCours],
            ['slug' => 'devoir-2-t1', 'nom' => 'Devoir 2', 'periode' => 't1', 'classes' => '6 classes', 'dates' => '10 – 14 nov. 2026', 'etat' => EtatExamen::Clos],
            ['slug' => 'devoir-1-t1', 'nom' => 'Devoir 1', 'periode' => 't1', 'classes' => '6 classes', 'dates' => '13 – 17 oct. 2026', 'etat' => EtatExamen::Clos],
            ['slug' => 'examen-blanc-t2', 'nom' => 'Examen blanc', 'periode' => 't2', 'classes' => '3e A', 'dates' => '16 – 20 févr. 2027', 'etat' => EtatExamen::Brouillon],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function examen(string $slug): ?array
    {
        return collect(self::examens())->firstWhere('slug', $slug);
    }

    /** @return array<string, string> */
    public static function periodes(): array
    {
        return ['t1' => 'Trimestre 1', 't2' => 'Trimestre 2'];
    }

    /** @return array<string, string> */
    public static function types(): array
    {
        return ['trimestriel' => 'Examen trimestriel', 'devoir' => 'Devoir', 'blanc' => 'Examen blanc'];
    }

    /** @return array<string, string> slug => libellé */
    public static function classes(): array
    {
        return ['6e-a' => '6e A', '6e-b' => '6e B', '5e-a' => '5e A', '5e-b' => '5e B', '4e-a' => '4e A', '3e-a' => '3e A'];
    }

    /** @return list<array{slug: string, nom: string, coef: int, bareme: int}> */
    public static function matieres(): array
    {
        return [
            ['slug' => 'maths', 'nom' => 'Mathématiques', 'coef' => 4, 'bareme' => 20],
            ['slug' => 'francais', 'nom' => 'Français', 'coef' => 4, 'bareme' => 20],
            ['slug' => 'anglais', 'nom' => 'Anglais', 'coef' => 2, 'bareme' => 20],
            ['slug' => 'svt', 'nom' => 'SVT', 'coef' => 2, 'bareme' => 20],
            ['slug' => 'hist-geo', 'nom' => 'Histoire-Géo', 'coef' => 2, 'bareme' => 20],
        ];
    }

    /** @return array<string, array<string, string>> règle => valeur => libellé */
    public static function regles(): array
    {
        return [
            'absence_justifiee' => ['exclue' => 'Exclue du calcul'],
            'absence_injustifiee' => ['etablissement' => 'Règle de l’établissement'],
            'rattrapage' => ['meilleure_note' => 'Meilleure note'],
        ];
    }

    /** @return list<array{nom: string, date: string, horaire: string, duree: string, bareme: string, classes: string}> */
    public static function epreuves(): array
    {
        return [
            ['nom' => 'Mathématiques', 'date' => '24 nov. 2026', 'horaire' => '08:00 – 10:00', 'duree' => '2 h', 'bareme' => 'Sur 20', 'classes' => '6 classes'],
            ['nom' => 'Français', 'date' => '25 nov. 2026', 'horaire' => '08:00 – 10:00', 'duree' => '2 h', 'bareme' => 'Sur 20', 'classes' => '6 classes'],
            ['nom' => 'Anglais', 'date' => '26 nov. 2026', 'horaire' => '08:00 – 09:30', 'duree' => '1 h 30', 'bareme' => 'Sur 20', 'classes' => '6 classes'],
            ['nom' => 'SVT', 'date' => '27 nov. 2026', 'horaire' => '10:30 – 12:00', 'duree' => '1 h 30', 'bareme' => 'Sur 20', 'classes' => '6 classes'],
            ['nom' => 'Histoire-Géo', 'date' => '28 nov. 2026', 'horaire' => '08:00 – 09:30', 'duree' => '1 h 30', 'bareme' => 'Sur 20', 'classes' => '6 classes'],
        ];
    }
}
