<?php

namespace App\Calcul;

use App\Enums\StatutNote;

/** Passage d'un élève à une épreuve ou à un rattrapage : son statut et, s'il était présent, sa note dans le barème d'origine (RB-NOT-002). */
final readonly class Tentative
{
    /** @param  ?StatutNote  $statut  null : présence pas encore relevée */
    public function __construct(
        public ?StatutNote $statut,
        public ?string $valeur = null,
        public string $noteMaximale = '20',
    ) {}
}
