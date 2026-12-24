<?php

namespace App\Support\Documents;

/** Liste à exporter, la même en PDF et en Excel (F-DOC-003, F-DOC-005). */
final readonly class Tableau
{
    /**
     * @param  array<string, string>  $entete  ce qui identifie la liste : année, classe, période… (RB-DOC-003)
     * @param  list<string>  $colonnes
     * @param  list<list<string|int|Nombre|null>>  $lignes
     * @param  list<string>  $remarques
     */
    public function __construct(
        public string $titre,
        public array $entete,
        public array $colonnes,
        public array $lignes,
        public array $remarques = [],
    ) {}
}
