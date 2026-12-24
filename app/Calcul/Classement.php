<?php

namespace App\Calcul;

use App\Enums\NumerotationRang;
use App\Enums\Sens;
use Brick\Math\BigDecimal;

/** Range des élèves, quel que soit le périmètre : classe, niveau, série, matière… (F-CAL-006, F-CAL-007, RB-CAL-013 à 015, REC-017). */
final class Classement
{
    /**
     * @param  list<Candidat>  $candidats
     * @param  list<Sens>  $sens  un par critère de départage ; vide : pas de départage
     * @return array<int|string, ?int> rang par élève ; à égalité parfaite, le même rang ; null : non classé
     */
    public static function ranger(array $candidats, NumerotationRang $numerotation, array $sens = []): array
    {
        $rangs = [];
        $classes = [];

        foreach ($candidats as $candidat) {
            $rangs[$candidat->id] = null;

            if ($candidat->valeur !== null) {
                $classes[] = $candidat;
            }
        }

        usort($classes, fn (Candidat $a, Candidat $b): int => self::comparer($a, $b, $sens));
        $rang = 0;

        foreach ($classes as $position => $candidat) {
            if ($position === 0 || self::comparer($classes[$position - 1], $candidat, $sens) !== 0) {
                $rang = $numerotation === NumerotationRang::Dense ? $rang + 1 : $position + 1;
            }

            $rangs[$candidat->id] = $rang;
        }

        return $rangs;
    }

    /** @param  list<Sens>  $sens */
    private static function comparer(Candidat $a, Candidat $b, array $sens): int
    {
        $ordre = BigDecimal::of($b->valeur)->compareTo($a->valeur);

        foreach ($sens as $i => $direction) {
            if ($ordre !== 0) {
                break;
            }

            [$x, $y] = [$a->criteres[$i] ?? null, $b->criteres[$i] ?? null];
            $ordre = $x === null || $y === null
                ? ($x === null) <=> ($y === null)
                : BigDecimal::of($x)->compareTo($y) * ($direction === Sens::Croissant ? 1 : -1);
        }

        return $ordre;
    }
}
