<?php

namespace App\Calcul;

/** Élève à classer : sa valeur officielle et ses critères de départage, dans l'ordre configuré (F-CAL-006, RB-CAL-013, RB-CAL-014). */
final readonly class Candidat
{
    /**
     * @param  ?string  $valeur  null : non classé
     * @param  list<?string>  $criteres  un critère absent passe après les autres
     */
    public function __construct(
        public int|string $id,
        public ?string $valeur,
        public array $criteres = [],
    ) {}
}
