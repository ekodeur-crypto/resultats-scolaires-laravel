<?php

namespace App\Support;

use App\Enums\EtatSaisie;

/**
 * DONNÉES DE MAQUETTE — à supprimer dès que les vrais modèles existent (lots 2 à 5).
 *
 * Les moyennes sont écrites en dur à dessein : le calcul réel passera par app/Calcul
 * en décimal exact (règles § 4), jamais par un float dans une vue ou un contrôleur.
 */
final class DonneesDemo
{
    /** @return array{annee: string, examen: string, utilisateur: array{nom: string, initiales: string, role: string}} */
    public static function contexte(): array
    {
        return [
            'annee' => '2026-2027',
            'examen' => 'Examen trimestriel · Trimestre 1',
            'utilisateur' => ['nom' => 'Marie D.', 'initiales' => 'MD', 'role' => 'Proviseur'],
        ];
    }

    /**
     * Examens proposés dans le sélecteur de la page Notes (maquette 8).
     *
     * @return array<string, string> identifiant => libellé
     */
    public static function examens(): array
    {
        return [
            'examen-t1' => 'Examen trimestriel · Trimestre 1',
            'devoir-2-t1' => 'Devoir 2 · Trimestre 1',
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function classes(): array
    {
        $lignes = [
            ['6e-a', '6e A', 38, 100, 0, EtatSaisie::Validee, true, true],
            ['6e-b', '6e B', 36, 100, 0, EtatSaisie::Validee, true, true],
            ['5e-a', '5e A', 40, 100, 0, EtatSaisie::Soumise, false, false],
            ['5e-b', '5e B', 39, 94, 2, EtatSaisie::EnSaisie, false, false],
            ['4e-a', '4e A', 35, 88, 5, EtatSaisie::EnSaisie, false, false],
            ['3e-a', '3e A', 34, 100, 0, EtatSaisie::Soumise, false, false],
        ];

        return array_map(fn (array $l): array => [
            'slug' => $l[0],
            'nom' => $l[1],
            'eleves' => $l[2],
            'saisie' => $l[3],
            'manquantes' => $l[4],
            'etat' => $l[5],
            'deliberation' => $l[6],
            'bulletins' => $l[7],
            // Une classe est prête quand ses notes sont validées, sa délibération faite et ses bulletins générés.
            'prete' => $l[5] === EtatSaisie::Validee && $l[6] && $l[7],
        ], $lignes);
    }

    /** @return array<string, mixed>|null */
    public static function classe(string $slug): ?array
    {
        return collect(self::classes())->firstWhere('slug', $slug);
    }

    /** @return list<array{nom: string, coef: int}> */
    public static function matieres(): array
    {
        return [
            ['nom' => 'Maths', 'coef' => 4],
            ['nom' => 'Français', 'coef' => 4],
            ['nom' => 'Anglais', 'coef' => 2],
            ['nom' => 'SVT', 'coef' => 2],
            ['nom' => 'Hist.-Géo', 'coef' => 2],
        ];
    }

    /**
     * Une note est un entier ; 'Abs. J.' (absence justifiée) et 'Disp.' (dispensé) sont des statuts exclus de la moyenne.
     *
     * @return list<array{nom: string, notes: list<int|string>, moyenne: string}>
     */
    public static function eleves(): array
    {
        return [
            ['nom' => 'Agbeko Selom', 'notes' => [15, 14, 16, 13, 15], 'moyenne' => '14,6'],
            ['nom' => 'Ahiavi Komla', 'notes' => [13, 12, 14, 11, 13], 'moyenne' => '12,6'],
            ['nom' => 'Amégan Mawuli', 'notes' => [8, 10, 9, 'Disp.', 10], 'moyenne' => '9,2'],
            ['nom' => 'Dossou Edem', 'notes' => [11, 12, 10, 13, 12], 'moyenne' => '11,6'],
            ['nom' => 'Kossi Yao', 'notes' => [12, 13, 11, 12, 14], 'moyenne' => '12,4'],
            ['nom' => 'Lawson Afi', 'notes' => [17, 16, 18, 15, 16], 'moyenne' => '16,4'],
            ['nom' => 'Mensah Ama', 'notes' => [14, 15, 13, 14, 16], 'moyenne' => '14,4'],
            ['nom' => 'Tchalla Akouvi', 'notes' => [9, 11, 'Abs. J.', 12, 10], 'moyenne' => '10,3'],
        ];
    }
}
