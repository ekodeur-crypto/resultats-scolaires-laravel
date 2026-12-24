<?php

namespace App\Actions\Concerns;

use App\Enums\FormatExport;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Documents\Excel;
use App\Support\Documents\Fichier;
use App\Support\Documents\Identite;
use App\Support\Documents\Pdf;
use App\Support\Documents\Tableau;

/** Produit une liste en PDF ou en Excel et note l'export au journal (F-DOC-005, SEC-010). */
trait ExporteTableau
{
    use RefuseOperation;

    private function exporter(User $auteur, Tableau $tableau, FormatExport $format, string $operation, string $ressource): Fichier
    {
        $etablissement = Identite::lire();
        $contenu = $format === FormatExport::Excel
            ? Excel::produire($tableau, $etablissement['nom'])
            : Pdf::produire('documents.liste', ['tableau' => $tableau, 'etablissement' => $etablissement, 'date' => now()], count($tableau->colonnes) > 7);
        Journal::operation($operation, $ressource, $auteur, nouvelle: ['document' => $tableau->titre, 'format' => $format->value]);

        return new Fichier(implode(' ', [$tableau->titre, $tableau->entete['Classe'] ?? $tableau->entete['Groupe'] ?? '', $tableau->entete['Année scolaire']]), $format, $contenu);
    }
}
