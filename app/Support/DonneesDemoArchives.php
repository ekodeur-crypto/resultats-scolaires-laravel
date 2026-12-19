<?php

namespace App\Support;

use App\Enums\EtatSauvegarde;

/**
 * DONNÉES DE MAQUETTE des archives, du journal d'audit et des sauvegardes (maquettes « Archives »,
 * « Journal d'audit », « Sauvegardes ») — à supprimer avec les vrais modèles (lots 1 et 10).
 */
final class DonneesDemoArchives
{
    /** @return list<array{annee: string, classes: string, eleves: string}> */
    public static function archives(): array
    {
        return [
            ['annee' => '2025-2026', 'classes' => '6 classes', 'eleves' => '222 élèves'],
            ['annee' => '2024-2025', 'classes' => '6 classes', 'eleves' => '222 élèves'],
            ['annee' => '2023-2024', 'classes' => '6 classes', 'eleves' => '222 élèves'],
        ];
    }

    /** @return list<array{date: string, utilisateur: string, action: string, objet: string}> */
    public static function journal(): array
    {
        return [
            ['date' => '14 déc. 2026 · 14:32', 'utilisateur' => 'Marie D.', 'action' => 'Validation des notes', 'objet' => '6e A'],
            ['date' => '14 déc. 2026 · 11:20', 'utilisateur' => 'Esso T.', 'action' => 'Génération des bulletins', 'objet' => '6e B'],
            ['date' => '13 déc. 2026 · 16:45', 'utilisateur' => 'Marie D.', 'action' => 'Correction d’une note verrouillée', 'objet' => '6e A · Esi A.'],
            ['date' => '12 déc. 2026 · 14:10', 'utilisateur' => 'Marie D.', 'action' => 'Publication des résultats', 'objet' => 'Devoir 2'],
            ['date' => '11 déc. 2026 · 09:03', 'utilisateur' => 'Esso T.', 'action' => 'Changement de classe', 'objet' => 'Agbeko Kofi'],
        ];
    }

    /** @return array<string, array{date: string, type: string, contenu: string, etat: EtatSauvegarde}> */
    public static function sauvegardes(): array
    {
        return [
            's1' => ['date' => '14 déc. 2026 · 02:00', 'type' => 'Automatique', 'contenu' => 'Complète', 'etat' => EtatSauvegarde::Reussie],
            's2' => ['date' => '13 déc. 2026 · 02:00', 'type' => 'Automatique', 'contenu' => 'Complète', 'etat' => EtatSauvegarde::Reussie],
            's3' => ['date' => '12 déc. 2026 · 02:00', 'type' => 'Automatique', 'contenu' => 'Complète', 'etat' => EtatSauvegarde::Echec],
        ];
    }
}
