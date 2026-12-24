<?php

namespace App\Calcul;

/** Une épreuve pour un élève, avec son poids et ses rattrapages dans l'ordre des dates (RB-EXA-006). */
final readonly class Evaluation
{
    /** @param  list<Tentative>  $rattrapages */
    public function __construct(
        public Tentative $initiale,
        public string $poids = '1',
        public array $rattrapages = [],
    ) {}
}
