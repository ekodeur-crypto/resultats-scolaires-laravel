<?php

namespace App\Calcul;

/** Épreuves d'une matière dans un examen, avec le coefficient et les règles gardés par cet examen (RB-PED-005). */
final readonly class ExamenEvalue
{
    /** @param  list<Evaluation>  $evaluations */
    public function __construct(
        public ReglesNotes $regles,
        public array $evaluations,
        public string $coefficient = '1',
    ) {}
}
