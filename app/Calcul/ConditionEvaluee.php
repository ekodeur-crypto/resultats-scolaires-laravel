<?php

namespace App\Calcul;

use App\Enums\Comparaison;
use Brick\Math\BigRational;

/** Une mesure de l'élève, comparée à la valeur choisie par l'école. */
final readonly class ConditionEvaluee
{
    public function __construct(public ?BigRational $mesure, public Comparaison $comparaison, public string $valeur) {}

    /** Une mesure inconnue (matière non suivie…) ne rend jamais une condition vraie. */
    public function vraie(): bool
    {
        if ($this->mesure === null) {
            return false;
        }

        $ecart = $this->mesure->compareTo(BigRational::of($this->valeur));

        return match ($this->comparaison) {
            Comparaison::AuMoins => $ecart >= 0,
            Comparaison::PlusQue => $ecart > 0,
            Comparaison::AuPlus => $ecart <= 0,
            Comparaison::MoinsQue => $ecart < 0,
            Comparaison::Egal => $ecart === 0,
        };
    }
}
