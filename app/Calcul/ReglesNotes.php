<?php

namespace App\Calcul;

use App\Enums\RegleRattrapage;
use App\Enums\RegleStatut;

/** Règles copiées dans l'examen : base commune, effet des absences, note retenue après un rattrapage (RB-NOT-006, F-EXA-006). */
final readonly class ReglesNotes
{
    public function __construct(
        public string $baseCommune,
        public RegleStatut $absenceJustifiee,
        public RegleStatut $absenceInjustifiee,
        public RegleStatut $dispense,
        public RegleStatut $nonEvalue,
        public ?RegleRattrapage $rattrapage = null,
    ) {}
}
