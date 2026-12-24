<?php

namespace App\Support\Bulletins;

use App\Enums\ColonneBulletin;
use App\Enums\TypeBloc;
use Brick\Math\BigDecimal;

/**
 * Présentation du bulletin choisie par l'école : blocs, colonnes, groupes de matières, seuils (F-DOC-001, décision 0017).
 * Le même tableau sert à l'éditeur, à l'aperçu et au PDF ; il est recopié dans chaque bulletin produit (RB-DOC-004).
 */
final class MiseEnPage
{
    /** Largeurs en douzièmes de page. */
    public const LARGEURS = [3 => 'Un quart', 4 => 'Un tiers', 6 => 'La moitié', 8 => 'Deux tiers', 9 => 'Trois quarts', 12 => 'Toute la largeur'];

    public const POLICES = ['petite' => 'Petite', 'normale' => 'Normale', 'grande' => 'Grande'];

    /**
     * Point de départ : le bulletin 2020-2021 de l'école. Tout se change ensuite dans l'éditeur. Les seuils des mentions
     * et les matières de chaque groupe restent à saisir par l'école.
     *
     * @return array<string, mixed>
     */
    public static function depart(): array
    {
        $bloc = fn (string $id, int $largeur = 12, string $titre = '', string $texte = ''): array => ['id' => $id, 'type' => $id, 'largeur' => $largeur, 'visible' => true, 'titre' => $titre, 'texte' => $texte];

        return self::normaliser([
            'police' => 'normale',
            'filigrane' => true,
            'couleur' => null,
            'blocs' => [
                $bloc('entete', titre: "RÉPUBLIQUE TOGOLAISE\nTravail Liberté Patrie", texte: "MINISTÈRE DES ENSEIGNEMENTS PRIMAIRE,\nSECONDAIRE, TECHNIQUE ET DE L’ARTISANAT"),
                $bloc('titre'),
                $bloc('eleve'),
                $bloc('notes'),
                $bloc('vie_scolaire', 4),
                $bloc('moyenne', 4, 'Moyenne générale'),
                $bloc('classe', 4, 'Résultats de la classe'),
                $bloc('distinctions', 4),
                $bloc('observations', 4, 'Observations'),
                $bloc('periodes', 4, 'Autres périodes'),
                $bloc('signatures', titre: 'Professeur titulaire'),
                ['id' => 'nb', 'type' => 'texte', 'largeur' => 12, 'visible' => true, 'titre' => '', 'texte' => 'NB : Il n’est délivré qu’un seul bulletin.'],
            ],
            'colonnes' => array_map(fn (ColonneBulletin $c): array => ['cle' => $c->value, 'libelle' => $c->libelle(), 'visible' => true], ColonneBulletin::cases()),
            'groupes' => [
                ['cle' => 'g1', 'libelle' => '1-Matières scientifiques', 'matieres' => []],
                ['cle' => 'g2', 'libelle' => '2-Matières littéraires', 'matieres' => []],
                ['cle' => 'g3', 'libelle' => '3-Matières facultatives', 'matieres' => []],
            ],
            'seuils' => [],
            'appreciation_automatique' => true,
            'rubriques' => self::liste(['retards' => 'Retards', 'absences' => 'Absences', 'punitions' => 'Punitions', 'exclusions' => 'Exclusions']),
            'distinctions' => self::liste(['felicitations' => 'Félicitations', 'encouragement' => 'Encouragement', 'tableau_honneur' => 'Tableau d’honneur', 'avertissement' => 'Avertissement', 'blame' => 'Blâme']),
        ]);
    }

    /**
     * Remet une présentation en ordre sans jamais échouer : l'aperçu reste visible pendant la saisie. Ce qui est inconnu
     * disparaît, ce qui manque revient masqué.
     *
     * @param  array<string, mixed>  $brut
     * @return array<string, mixed>
     */
    public static function normaliser(array $brut): array
    {
        return [
            'police' => array_key_exists(self::texte($brut['police'] ?? null, 10), self::POLICES) ? $brut['police'] : 'normale',
            'filigrane' => (bool) ($brut['filigrane'] ?? false),
            'couleur' => preg_match('/^#[0-9a-f]{6}$/iD', self::texte($brut['couleur'] ?? null, 7)) === 1 ? $brut['couleur'] : null,
            'blocs' => self::blocs(self::lignes($brut, 'blocs')),
            'colonnes' => self::colonnes(self::lignes($brut, 'colonnes')),
            'groupes' => array_map(fn (array $g): array => [
                ...self::entree($g), 'matieres' => array_values(array_unique(array_map(intval(...), array_filter(is_array($g['matieres'] ?? null) ? $g['matieres'] : [], is_numeric(...))))),
            ], self::lignes($brut, 'groupes')),
            'seuils' => array_map(fn (array $s): array => ['minimum' => str_replace(',', '.', trim(self::texte($s['minimum'] ?? null, 10))), 'libelle' => self::texte($s['libelle'] ?? null, 40)], self::lignes($brut, 'seuils')),
            'appreciation_automatique' => (bool) ($brut['appreciation_automatique'] ?? false),
            'rubriques' => array_map(self::entree(...), self::lignes($brut, 'rubriques')),
            'distinctions' => array_map(self::entree(...), self::lignes($brut, 'distinctions')),
        ];
    }

    /**
     * Blocs visibles, rangés côte à côte tant qu'ils tiennent dans la largeur.
     *
     * @param  array<string, mixed>  $mise
     * @return list<list<array<string, mixed>>>
     */
    public static function rangees(array $mise): array
    {
        [$rangees, $place] = [[], 0];

        foreach ($mise['blocs'] as $bloc) {
            if (! $bloc['visible']) {
                continue;
            }

            if ($bloc['largeur'] > $place) {
                $rangees[] = [];
                $place = 12;
            }

            $rangees[array_key_last($rangees)][] = $bloc;
            $place -= $bloc['largeur'];
        }

        return $rangees;
    }

    /**
     * Mention de l'école pour une moyenne sur 20 ; null : aucun seuil atteint. Un seuil à moitié saisi est ignoré.
     *
     * @param  array<string, mixed>  $mise
     */
    public static function mention(array $mise, BigDecimal $surVingt): ?string
    {
        $atteints = array_filter($mise['seuils'], fn (array $s): bool => preg_match('/^\d{1,2}(\.\d{1,2})?$/D', $s['minimum']) === 1 && $surVingt->isGreaterThanOrEqualTo($s['minimum']));
        usort($atteints, fn (array $a, array $b): int => BigDecimal::of($b['minimum'])->compareTo($a['minimum']));

        return $atteints[0]['libelle'] ?? null;
    }

    /**
     * @param  list<array<string, mixed>>  $lignes
     * @return list<array<string, mixed>>
     */
    private static function blocs(array $lignes): array
    {
        $blocs = [];

        foreach ($lignes as $ligne) {
            $type = TypeBloc::tryFrom(self::texte($ligne['type'] ?? null, 20));
            // Un seul bloc de chaque sorte, sauf les textes libres.
            $id = $type === TypeBloc::Texte ? self::cle($ligne['id'] ?? null) : $type?->value;

            if ($type !== null) {
                $blocs[$id] ??= self::bloc($type, $id, $ligne);
            }
        }

        foreach (TypeBloc::cases() as $type) {
            if ($type !== TypeBloc::Texte) {
                $blocs[$type->value] ??= self::bloc($type, $type->value, ['visible' => false]);
            }
        }

        return array_values($blocs);
    }

    /**
     * @param  array<string, mixed>  $ligne
     * @return array<string, mixed>
     */
    private static function bloc(TypeBloc $type, string $id, array $ligne): array
    {
        $largeur = (int) (is_numeric($ligne['largeur'] ?? null) ? $ligne['largeur'] : 12);

        return [
            'id' => $id, 'type' => $type->value,
            'largeur' => array_key_exists($largeur, self::LARGEURS) ? $largeur : 12,
            'visible' => (bool) ($ligne['visible'] ?? true),
            'titre' => self::texte($ligne['titre'] ?? null, 200),
            'texte' => self::texte($ligne['texte'] ?? null, 1000),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $lignes
     * @return list<array{cle: string, libelle: string, visible: bool}>
     */
    private static function colonnes(array $lignes): array
    {
        $colonnes = [];

        foreach ([...$lignes, ...array_map(fn (ColonneBulletin $c): array => ['cle' => $c->value, 'libelle' => $c->libelle(), 'visible' => false], ColonneBulletin::cases())] as $ligne) {
            $colonne = ColonneBulletin::tryFrom(self::texte($ligne['cle'] ?? null, 20));

            if ($colonne !== null) {
                $colonnes[$colonne->value] ??= ['cle' => $colonne->value, 'libelle' => self::texte($ligne['libelle'] ?? null, 40), 'visible' => $colonne === ColonneBulletin::Matiere || ($ligne['visible'] ?? false)];
            }
        }

        return array_values($colonnes);
    }

    /**
     * @param  array<string, string>  $libelles
     * @return list<array{cle: string, libelle: string}>
     */
    private static function liste(array $libelles): array
    {
        return array_map(fn (string $cle, string $libelle): array => ['cle' => $cle, 'libelle' => $libelle], array_keys($libelles), $libelles);
    }

    /**
     * @param  array<string, mixed>  $ligne
     * @return array{cle: string, libelle: string}
     */
    private static function entree(array $ligne): array
    {
        return ['cle' => self::cle($ligne['cle'] ?? null), 'libelle' => self::texte($ligne['libelle'] ?? null, 80)];
    }

    /**
     * @param  array<string, mixed>  $brut
     * @return list<array<string, mixed>>
     */
    private static function lignes(array $brut, string $cle): array
    {
        return array_values(array_filter(is_array($brut[$cle] ?? null) ? $brut[$cle] : [], is_array(...)));
    }

    private static function cle(mixed $valeur): string
    {
        return is_string($valeur) && preg_match('/^[a-z0-9_]{1,30}$/D', $valeur) === 1 ? $valeur : 'c'.bin2hex(random_bytes(5));
    }

    private static function texte(mixed $valeur, int $maximum): string
    {
        return is_scalar($valeur) ? mb_substr((string) $valeur, 0, $maximum) : '';
    }
}
