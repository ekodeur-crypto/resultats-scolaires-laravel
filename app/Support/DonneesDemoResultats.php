<?php

namespace App\Support;

use App\Enums\DecisionDeliberation;
use App\Enums\EtatDecisions;
use App\Enums\EtatPublication;

/**
 * DONNÉES DE MAQUETTE de l'espace administration : délibérations, documents, statistiques,
 * publications et corrections (maquettes 24 à 25 et 29 à 35) — à supprimer avec les vrais modèles.
 *
 * Moyennes, taux et rangs sont du texte écrit en dur : le calcul réel passera par app/Calcul
 * en décimal exact (règles § 4), jamais par un float dans une vue ou un contrôleur.
 */
final class DonneesDemoResultats
{
    /** @return list<array<string, mixed>> */
    public static function deliberations(): array
    {
        return [
            ['slug' => '6e-a', 'nom' => '6e A', 'eleves' => 38, 'valides' => true, 'proposition' => 'Générée', 'decisions' => EtatDecisions::AValider],
            ['slug' => '6e-b', 'nom' => '6e B', 'eleves' => 36, 'valides' => true, 'proposition' => 'Générée', 'decisions' => EtatDecisions::Validee],
            ['slug' => '5e-a', 'nom' => '5e A', 'eleves' => 40, 'valides' => false, 'proposition' => null, 'decisions' => null],
            ['slug' => '5e-b', 'nom' => '5e B', 'eleves' => 39, 'valides' => false, 'proposition' => null, 'decisions' => null],
            ['slug' => '4e-a', 'nom' => '4e A', 'eleves' => 35, 'valides' => false, 'proposition' => null, 'decisions' => null],
            ['slug' => '3e-a', 'nom' => '3e A', 'eleves' => 34, 'valides' => false, 'proposition' => null, 'decisions' => null],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function deliberation(string $slug): ?array
    {
        return collect(self::deliberations())->firstWhere('slug', $slug);
    }

    /**
     * Élèves visibles dans la maquette (8 sur 38) de la délibération de 6e A.
     * `conseil` : proposition du conseil de classe, conservée séparément de la proposition automatique.
     *
     * @return array<string, array{nom: string, moyenne: string, rang: int, proposition: DecisionDeliberation, conseil: ?DecisionDeliberation, decision: DecisionDeliberation}>
     */
    public static function elevesDeliberation(): array
    {
        $admis = DecisionDeliberation::Admis;

        return [
            'e1' => ['nom' => 'Amoussou Esi', 'moyenne' => '16,20', 'rang' => 1, 'proposition' => $admis, 'conseil' => null, 'decision' => $admis],
            'e2' => ['nom' => 'Kpogo Selom', 'moyenne' => '15,40', 'rang' => 2, 'proposition' => $admis, 'conseil' => null, 'decision' => $admis],
            'e3' => ['nom' => 'Tevi Akouvi', 'moyenne' => '14,90', 'rang' => 3, 'proposition' => $admis, 'conseil' => null, 'decision' => $admis],
            'e4' => ['nom' => 'Mawuena Dzifa', 'moyenne' => '14,70', 'rang' => 4, 'proposition' => $admis, 'conseil' => null, 'decision' => $admis],
            'e5' => ['nom' => 'Agbeko Kofi', 'moyenne' => '14,57', 'rang' => 5, 'proposition' => $admis, 'conseil' => null, 'decision' => $admis],
            'e6' => ['nom' => 'Dogbe Yawo', 'moyenne' => '13,80', 'rang' => 6, 'proposition' => $admis, 'conseil' => null, 'decision' => $admis],
            'e7' => ['nom' => 'Folly Edoh', 'moyenne' => '12,10', 'rang' => 7, 'proposition' => $admis, 'conseil' => DecisionDeliberation::PassageConditionnel, 'decision' => DecisionDeliberation::PassageConditionnel],
            'e8' => ['nom' => 'Quashie Ama', 'moyenne' => '9,30', 'rang' => 8, 'proposition' => DecisionDeliberation::Redoublant, 'conseil' => DecisionDeliberation::Redoublant, 'decision' => DecisionDeliberation::Redoublant],
        ];
    }

    /** @return list<array{nom: string, resultats: ?string, bulletins: ?string, releves: ?string}> */
    public static function documents(): array
    {
        return [
            ['nom' => '6e A', 'resultats' => 'Version 1 validée', 'bulletins' => 'Générés · v1', 'releves' => 'Générés · v1'],
            ['nom' => '6e B', 'resultats' => 'Version 1 validée', 'bulletins' => 'Générés · v1', 'releves' => 'Générés · v1'],
            ['nom' => '5e A', 'resultats' => null, 'bulletins' => null, 'releves' => null],
            ['nom' => '5e B', 'resultats' => null, 'bulletins' => null, 'releves' => null],
            ['nom' => '4e A', 'resultats' => null, 'bulletins' => null, 'releves' => null],
            ['nom' => '3e A', 'resultats' => null, 'bulletins' => null, 'releves' => null],
        ];
    }

    /** @return array<string, string> clé => libellé */
    public static function typesDocuments(): array
    {
        return [
            'bulletins' => 'Bulletins',
            'releves' => 'Relevés de notes',
            'listes' => 'Listes et classements',
            'pv' => 'Procès-verbaux',
        ];
    }

    /**
     * @return array{sous_titre: string, taux: string, moyenne: string, eleves: int, repartition: list<array{tranche: string, effectif: int}>, matieres: list<array{nom: string, moyenne: string, taux: string}>}
     */
    public static function statistiques(): array
    {
        return [
            'sous_titre' => 'Trimestre 1 · 6e A et 6e B (classes validées)',
            'taux' => '84 %',
            'moyenne' => '12,9 / 20',
            'eleves' => 74,
            'repartition' => [
                ['tranche' => '0 – 5', 'effectif' => 1],
                ['tranche' => '5 – 10', 'effectif' => 11],
                ['tranche' => '10 – 15', 'effectif' => 41],
                ['tranche' => '15 – 20', 'effectif' => 21],
            ],
            'matieres' => [
                ['nom' => 'Mathématiques', 'moyenne' => '12,6', 'taux' => '78 %'],
                ['nom' => 'Français', 'moyenne' => '12,9', 'taux' => '82 %'],
                ['nom' => 'Anglais', 'moyenne' => '13,8', 'taux' => '88 %'],
                ['nom' => 'SVT', 'moyenne' => '12,4', 'taux' => '77 %'],
                ['nom' => 'Histoire-Géo', 'moyenne' => '13,1', 'taux' => '85 %'],
            ],
        ];
    }

    /** @return array<string, array{date: string, perimetre: string, version: string, auteur: string, etat: EtatPublication}> */
    public static function publications(): array
    {
        return [
            'p1' => ['date' => '12 déc. 2026 · 14:10', 'perimetre' => 'Devoir 2 · 6e A, 6e B', 'version' => 'v1', 'auteur' => 'Marie D.', 'etat' => EtatPublication::Publiee],
            'p2' => ['date' => '29 nov. 2026 · 09:00', 'perimetre' => 'Devoir 1 · Toutes les classes', 'version' => 'v1', 'auteur' => 'Marie D.', 'etat' => EtatPublication::Publiee],
            'p3' => ['date' => '15 nov. 2026 · 16:30', 'perimetre' => 'Devoir 1 · 4e A', 'version' => 'v1', 'auteur' => 'Esso T.', 'etat' => EtatPublication::Suspendue],
        ];
    }

    /**
     * Note à corriger (maquettes 25 et 35) : listes de choix et valeur actuelle de la note choisie.
     *
     * @return array{classes: array<string, string>, eleves: array<string, string>, matieres: array<string, string>, evaluations: array<string, string>, publications: array<string, string>, valeur_actuelle: string, bareme: int}
     */
    public static function correction(): array
    {
        return [
            'classes' => ['6e-a' => '6e A'],
            'eleves' => ['amoussou-esi' => 'Amoussou Esi'],
            'matieres' => ['maths' => 'Mathématiques'],
            'evaluations' => ['examen-trimestriel-t1' => 'Examen trimestriel · Trimestre 1'],
            'publications' => ['p1' => 'Devoir 2 · 6e A, 6e B · v1'],
            'valeur_actuelle' => '14',
            'bareme' => 20,
        ];
    }

    /** @return list<string> */
    public static function etapesCorrection(): array
    {
        return [
            'Demande avec motif',
            'Examen de la demande',
            'Approbation si nécessaire',
            'Recalcul et nouvelle version des documents',
            'Élèves et parents prévenus',
        ];
    }
}
