<?php

namespace App\Calcul;

use Brick\Math\BigRational;

/** Moyenne exacte d'une matière et les notes retenues qui l'expliquent (F-CAL-002, F-CAL-008). */
final readonly class ResultatMatiere
{
    /**
     * @param  ?BigRational  $moyenne  null : bloquée, ou aucune note à compter
     * @param  list<list<NoteRetenue>>  $retenues  par examen puis par épreuve, dans l'ordre reçu
     * @param  list<string>  $blocages
     * @param  array<string, BigRational>  $parNature  moyenne des notes de classe et des compositions, celles qui existent
     */
    public function __construct(
        public ?BigRational $moyenne,
        public array $retenues,
        public array $blocages,
        public array $parNature = [],
    ) {}
}
