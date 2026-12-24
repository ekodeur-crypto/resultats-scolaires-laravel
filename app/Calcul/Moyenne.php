<?php

namespace App\Calcul;

use App\Enums\ModePresentation;
use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/** Moyennes en fractions exactes ; seule la valeur officielle est arrondie ou tronquée (RB-CAL-002, RB-CAL-003, RB-CAL-008 à 011). */
final class Moyenne
{
    /**
     * Σ(note × poids) / Σ poids. Sert aussi à réunir les périodes d'une année (F-CAL-008).
     *
     * @param  list<array{BigRational, BigRational|string}>  $notes  note et poids
     * @return ?BigRational null : rien à compter, donc pas de moyenne
     */
    public static function ponderee(array $notes): ?BigRational
    {
        [$somme, $total] = [BigRational::zero(), BigRational::zero()];

        foreach ($notes as [$note, $poids]) {
            $poids = BigRational::of($poids);

            if (! $poids->isPositive()) {
                throw new InvalidArgumentException('Un coefficient est supérieur à zéro.');
            }

            $somme = $somme->plus($note->multipliedBy($poids));
            $total = $total->plus($poids);
        }

        return $total->isZero() ? null : $somme->dividedBy($total);
    }

    /** Valeur affichée. Ne jamais s'en servir pour un autre calcul : repartir de la valeur exacte. */
    public static function officielle(BigRational $exacte, ModePresentation $mode, int $decimales): string
    {
        return $exacte->toScale($decimales, $mode === ModePresentation::Arrondi ? RoundingMode::HalfUp : RoundingMode::Down)->toString();
    }
}
