<?php

namespace App\Support;

use App\Enums\EtatSaisie;
use App\Enums\StatutNote;

/**
 * DONNÉES DE MAQUETTE de l'espace enseignant — à supprimer avec DonneesDemo
 * dès que les vrais modèles existent (lots 2 à 5).
 */
final class DonneesDemoEnseignant
{
    /** @return array{annee: string, examen: string, utilisateur: array{nom: string, initiales: string, role: string}} */
    public static function contexte(): array
    {
        return [
            'annee' => '2026-2027',
            'examen' => 'Examen trimestriel · Trimestre 1',
            'utilisateur' => ['nom' => 'Marie D.', 'initiales' => 'MD', 'role' => 'Enseignante'],
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function classes(): array
    {
        return [
            ['slug' => '5e-b', 'nom' => '5e B', 'matiere' => 'Mathématiques', 'eleves' => 39, 'saisies' => 37, 'etat' => EtatSaisie::EnSaisie],
            ['slug' => '4e-a', 'nom' => '4e A', 'matiere' => 'Mathématiques', 'eleves' => 35, 'saisies' => 31, 'etat' => EtatSaisie::EnSaisie],
            ['slug' => '3e-a', 'nom' => '3e A', 'matiere' => 'Mathématiques', 'eleves' => 34, 'saisies' => 34, 'etat' => EtatSaisie::Soumise],
            ['slug' => '6e-b', 'nom' => '6e B', 'matiere' => 'Mathématiques', 'eleves' => 36, 'saisies' => 36, 'etat' => EtatSaisie::Validee],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function classe(string $slug): ?array
    {
        return collect(self::classes())->firstWhere('slug', $slug);
    }

    /** Barème de l'examen (paramètre de l'examen, F-EXA-*). */
    public static function bareme(): int
    {
        return 20;
    }

    /**
     * Élèves visibles dans la maquette (10 sur 39). Les autres sont résumés par horsVue().
     *
     * @return list<array{id: string, nom: string}>
     */
    public static function eleves(): array
    {
        return [
            ['id' => 'e1', 'nom' => 'Adjovi Prince'],
            ['id' => 'e2', 'nom' => 'Agbeko Selom'],
            ['id' => 'e3', 'nom' => 'Ahiavi Komla'],
            ['id' => 'e4', 'nom' => 'Amégan Mawuli'],
            ['id' => 'e5', 'nom' => 'Atsu Esso'],
            ['id' => 'e6', 'nom' => 'Dossou Edem'],
            ['id' => 'e7', 'nom' => 'Gbedemah Sena'],
            ['id' => 'e8', 'nom' => 'Lawson Afi'],
            ['id' => 'e9', 'nom' => 'Mensah Ama'],
            ['id' => 'e10', 'nom' => 'Tchalla Akouvi'],
        ];
    }

    /**
     * Saisies de départ, indexées par identifiant d'élève. Les notes sont du texte
     * (jamais de float) : le calcul passera par app/Calcul en décimal exact.
     *
     * @return array<string, array{note: string, statut: string, appreciation: string}>
     */
    public static function saisiesInitiales(): array
    {
        $p = StatutNote::Present->value;

        return [
            'e1' => ['note' => '14,5', 'statut' => $p, 'appreciation' => ''],
            'e2' => ['note' => '15', 'statut' => $p, 'appreciation' => ''],
            'e3' => ['note' => '12', 'statut' => $p, 'appreciation' => ''],
            'e4' => ['note' => '8', 'statut' => $p, 'appreciation' => 'À encourager'],
            'e5' => ['note' => '', 'statut' => $p, 'appreciation' => ''],
            'e6' => ['note' => '11', 'statut' => $p, 'appreciation' => ''],
            'e7' => ['note' => '', 'statut' => StatutNote::Dispense->value, 'appreciation' => ''],
            'e8' => ['note' => '17', 'statut' => $p, 'appreciation' => 'Excellent travail'],
            'e9' => ['note' => '14', 'statut' => $p, 'appreciation' => ''],
            'e10' => ['note' => '', 'statut' => StatutNote::AbsenceJustifiee->value, 'appreciation' => ''],
        ];
    }

    /**
     * Élèves non affichés dans la maquette (29 sur 39) : 30 notes saisies, 1 manquante.
     * Permet d'afficher « 37 notes sur 39, 2 manquantes » comme sur la maquette.
     *
     * @return array{saisies: int, manquantes: int}
     */
    public static function horsVue(): array
    {
        return ['saisies' => 30, 'manquantes' => 1];
    }
}
