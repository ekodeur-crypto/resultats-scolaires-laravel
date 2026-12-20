<?php

namespace App\Support;

/**
 * DONNÉES DE MAQUETTE de l'espace élève — à supprimer avec DonneesDemo
 * dès que les vrais modèles existent (lots 2 à 5 et 9).
 *
 * Moyennes, rang et notes sont du texte écrit en dur : le calcul réel passera par
 * app/Calcul en décimal exact (règles § 4), jamais par un float.
 */
final class DonneesDemoEleve
{
    /** @return array<string, mixed> */
    public static function contexte(): array
    {
        return [
            'annee' => '2026-2027',
            'utilisateur' => ['nom' => 'Kofi Agbeko', 'initiales' => 'KA', 'role' => 'Élève'],
            'eleve' => [
                'prenom' => 'Kofi',
                'nom' => 'Agbeko',
                'initiales' => 'KA',
                'classe' => '6e A',
                'effectif' => 38,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function resultats(): array
    {
        return [
            'periode' => 'Examen trimestriel · Trimestre 1',
            'publie_le' => '12 décembre 2026',
            'moyenne' => '14,57',
            'bareme' => 20,
            'rang' => 5,
            // 'note' : texte, ou 'statut' si la matière n'est pas notée (exclue de la moyenne).
            'matieres' => [
                ['nom' => 'Mathématiques', 'coef' => 4, 'note' => '15'],
                ['nom' => 'Français', 'coef' => 4, 'note' => '14'],
                ['nom' => 'Anglais', 'coef' => 2, 'note' => '16'],
                ['nom' => 'SVT', 'coef' => 2, 'note' => '13'],
                ['nom' => 'Histoire-Géo', 'coef' => 2, 'note' => '15'],
                ['nom' => 'EPS', 'coef' => 1, 'statut' => 'Dispensé'],
            ],
            'appreciation' => 'Bon trimestre, poursuivez vos efforts.',
            'version' => 1,
        ];
    }

    /** @return list<array{titre: string, texte: string, date: string, lue: bool}> */
    public static function notifications(): array
    {
        return [
            ['titre' => 'Résultats du Trimestre 1 publiés', 'texte' => 'Vos résultats sont disponibles.', 'date' => '12 déc.', 'lue' => false],
            ['titre' => 'Bulletin disponible', 'texte' => 'Le bulletin du Trimestre 1 peut être téléchargé.', 'date' => '12 déc.', 'lue' => false],
            ['titre' => 'Inscription validée', 'texte' => 'Votre inscription 2026-2027 est validée.', 'date' => '3 sept.', 'lue' => true],
        ];
    }

        /** @return list<array{titre: string, detail: string, etat: string}> */
    public static function historique(): array
    {
        return [
            ['titre' => '2026-2027 · Trimestre 1', 'detail' => '6e A · Moyenne 14,57 · Rang 5/38', 'etat' => 'En cours'],
            ['titre' => '2025-2026', 'detail' => 'CM2 · Admis', 'etat' => 'Clôturée'],
            ['titre' => '2024-2025', 'detail' => 'CM1 · Admis', 'etat' => 'Clôturée'],
        ];
    }

    public static function nonLues(): int
    {
        return count(array_filter(self::notifications(), fn (array $n): bool => ! $n['lue']));
    }
}
