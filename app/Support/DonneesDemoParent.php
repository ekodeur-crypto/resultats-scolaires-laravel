<?php

namespace App\Support;

/**
 * DONNÉES DE MAQUETTE de l'espace parent (maquettes 20 à 23) — à supprimer avec les vrais modèles
 * (lots 3 et 9). Un parent ne voit que ses enfants associés (règles § 2) : en vrai, la liste vient
 * des associations du parent connecté, jamais d'un identifiant d'URL seul.
 */
final class DonneesDemoParent
{
    /** @return array{annee: string, utilisateur: array{nom: string, initiales: string, role: string}} */
    public static function contexte(): array
    {
        return [
            'annee' => '2026-2027',
            'utilisateur' => ['nom' => 'Agbeko Mensah', 'initiales' => 'AM', 'role' => 'Parent'],
        ];
    }

    /** @return array<string, array{slug: string, prenom: string, nom: string, initiales: string, classe: string, publie: bool, statut: string}> */
    public static function enfants(): array
    {
        return [
            'kofi' => ['slug' => 'kofi', 'prenom' => 'Kofi', 'nom' => 'Agbeko', 'initiales' => 'KA', 'classe' => '6e A', 'publie' => true, 'statut' => 'Résultats du Trimestre 1 disponibles'],
            'ama' => ['slug' => 'ama', 'prenom' => 'Ama', 'nom' => 'Agbeko', 'initiales' => 'AA', 'classe' => '5e B', 'publie' => false, 'statut' => 'Résultats non publiés'],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function enfant(?string $slug): ?array
    {
        return $slug === null ? array_values(self::enfants())[0] : (self::enfants()[$slug] ?? null);
    }

    public static function periode(): string
    {
        return 'Examen trimestriel · Trimestre 1';
    }

    /** @return list<array{titre: string, detail: string}> */
    public static function documents(): array
    {
        return [
            ['titre' => 'Bulletin · Trimestre 1', 'detail' => 'PDF · Version 1 · 12 déc. 2026'],
            ['titre' => 'Relevé de notes · Trimestre 1', 'detail' => 'PDF · Version 1 · 12 déc. 2026'],
        ];
    }

        /** @return list<array{titre: string, texte: string, date: string, lue: bool}> */
    public static function notifications(): array
    {
        return [
            ['titre' => 'Résultats de Kofi publiés', 'texte' => 'Trimestre 1 · 6e A', 'date' => '12 déc.', 'lue' => false],
            ['titre' => 'Bulletin de Kofi disponible', 'texte' => 'Trimestre 1', 'date' => '12 déc.', 'lue' => true],
            ['titre' => 'Résultats d’Ama', 'texte' => 'Pas encore publiés', 'date' => '10 déc.', 'lue' => true],
        ];
    }

}
