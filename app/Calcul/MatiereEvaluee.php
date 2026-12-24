<?php

namespace App\Calcul;

/** Une matière pour un élève : son coefficient et les examens à compter. Un seul examen, ou tous ceux d'une période. */
final readonly class MatiereEvaluee
{
    /** @param  list<ExamenEvalue>  $examens */
    public function __construct(
        public string $coefficient,
        public array $examens,
    ) {}
}
