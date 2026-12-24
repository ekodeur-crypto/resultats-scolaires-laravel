<?php

namespace App\Support\Documents;

use App\Enums\FormatExport;
use App\Models\Document;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Relevés en PDF à partir de leur contenu figé, un élève par page (RB-DOC-007). */
final class PdfReleves
{
    /**
     * @param  Collection<int, Document>  $documents
     * @param  bool  $avecRang  faux : l'école n'a pas publié le rang
     */
    public static function produire(Collection $documents, bool $avecRang = true): Fichier
    {
        if ($documents->contains(fn (Document $d): bool => ! $d->estIntact())) {
            throw ValidationException::withMessages(['documents' => 'Le contenu d’un relevé a été modifié hors de la plateforme : il n’est plus valable.']);
        }

        $pages = $documents->map(fn (Document $d): array => [
            'document' => $d, ...$d->donnees(), ...($avecRang ? [] : ['rang' => null, 'effectif' => null]),
            'precedente' => $d->version === 1 ? null : Document::query()->where($d->only(['inscription_id', 'periode_id']) + ['type' => $d->type, 'version' => $d->version - 1])->value('genere_le'),
        ]);
        $premier = $pages->first();
        $nom = implode(' ', ['Relevé', $documents->count() === 1 ? $premier['eleve']['matricule'] : $premier['classe'], $premier['periode'], $premier['annee']]);

        return new Fichier($nom, FormatExport::Pdf, Pdf::produire('documents.releve', ['pages' => $pages], numeroter: $documents->count() === 1));
    }
}
