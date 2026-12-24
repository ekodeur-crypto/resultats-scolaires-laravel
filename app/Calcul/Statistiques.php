<?php

namespace App\Calcul;

use App\Enums\ModePresentation;
use Brick\Math\BigDecimal;
use Brick\Math\BigRational;

/**
 * Moyenne, taux de réussite et répartition d'une liste de résultats (F-STA-002). La moyenne part des valeurs exactes ;
 * le taux et les tranches, de la valeur affichée, celle que l'école et les familles lisent.
 */
final class Statistiques
{
    /**
     * @param  list<array{exacte: string, officielle: string, base: string}>  $valeurs
     * @param  string  $base  base commune de tous les chiffres rendus, du seuil et des tranches
     * @param  list<string>  $tranches  bornes croissantes ; chaque tranche contient sa borne basse, la dernière aussi la haute
     * @return array{effectif: int, moyenne: ?string, reussites: ?int, taux: ?string, repartition: list<array{de: string, a: string, effectif: int}>}
     */
    public static function resumer(array $valeurs, string $base, ?string $seuil, array $tranches, ModePresentation $mode, int $decimales): array
    {
        $ramener = fn (string $valeur, string $source): BigRational => BigRational::of($valeur)->multipliedBy($base)->dividedBy($source);
        $officielles = array_map(fn (array $v): BigRational => $ramener($v['officielle'], $v['base']), $valeurs);
        $moyenne = Moyenne::ponderee(array_map(fn (array $v): array => [$ramener($v['exacte'], $v['base']), '1'], $valeurs));
        $effectif = count($valeurs);
        $reussites = $seuil === null ? null : count(array_filter($officielles, fn (BigRational $v): bool => $v->isGreaterThanOrEqualTo($seuil)));
        $repartition = [];

        for ($i = 0; $i < count($tranches) - 1; $i++) {
            [$de, $a, $derniere] = [$tranches[$i], $tranches[$i + 1], $i === count($tranches) - 2];
            $repartition[] = ['de' => $de, 'a' => $a, 'effectif' => count(array_filter($officielles, fn (BigRational $v): bool => $v->isGreaterThanOrEqualTo($de)
                && ($derniere ? $v->isLessThanOrEqualTo($a) : $v->isLessThan($a))))];
        }

        return [
            'effectif' => $effectif,
            'moyenne' => $moyenne === null ? null : Moyenne::officielle($moyenne, $mode, $decimales),
            'reussites' => $reussites,
            'taux' => $reussites === null || $effectif === 0 ? null
                : Moyenne::officielle(BigRational::of(BigDecimal::of($reussites)->multipliedBy(100))->dividedBy($effectif), ModePresentation::Arrondi, 1),
            'repartition' => $repartition,
        ];
    }
}
