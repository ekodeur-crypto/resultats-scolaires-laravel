<?php

namespace App\Calcul;

/** Choisit la règle à appliquer : la première dont toutes les conditions sont vraies (F-DEL-002). */
final class Progression
{
    /**
     * @param  array<int, list<ConditionEvaluee>>  $regles  par identifiant, dans l'ordre ; sans condition, une règle est toujours vraie
     * @return ?int identifiant de la règle ; null : aucune proposition
     */
    public static function choisir(array $regles): ?int
    {
        return array_find_key($regles, fn (array $conditions): bool => array_all($conditions, fn (ConditionEvaluee $c): bool => $c->vraie()));
    }
}
