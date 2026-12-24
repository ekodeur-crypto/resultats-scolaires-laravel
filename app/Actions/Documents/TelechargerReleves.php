<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\RefuseOperation;
use App\Enums\FormatExport;
use App\Enums\TypeDocument;
use App\Models\Document;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use App\Support\Documents\Fichier;
use App\Support\Documents\Pdf;
use Illuminate\Auth\Access\AuthorizationException;

/** Relevés en PDF, un par page, à partir du contenu figé (F-DOC-005, RB-DOC-006, RB-DOC-007, AUT-012). */
final class TelechargerReleves
{
    use RefuseOperation;

    /** Limite technique : le PDF doit tenir dans les 128 Mo d'un hébergement simple. Une classe plus grande se fait en deux fois. */
    private const MAXIMUM = 30;

    /** @param  list<int>  $ids */
    public function executer(User $auteur, array $ids): Fichier
    {
        $ids = array_values(array_unique($ids));

        if ($ids === [] || count($ids) > self::MAXIMUM) {
            $this->refuser('documents', 'Choisissez entre 1 et '.self::MAXIMUM.' relevés.');
        }

        $documents = Autorisation::limiter(Document::query(), $auteur, 'documents.generer_releves')
            ->where('type', TypeDocument::Releve)->whereKey($ids)->get()->sortBy(fn (Document $d): int => (int) array_search($d->id, $ids, true))->values();

        // Un seul relevé hors de ses droits, et rien ne sort.
        if ($documents->count() !== count($ids)) {
            throw new AuthorizationException('Vous n’avez pas ce droit ici.');
        }

        if ($documents->contains(fn (Document $d): bool => ! $d->estIntact())) {
            $this->refuser('documents', 'Le contenu d’un relevé a été modifié hors de la plateforme : il n’est plus valable.');
        }

        $pages = $documents->map(fn (Document $d): array => [
            'document' => $d, ...$d->donnees(),
            'precedente' => $d->version === 1 ? null : Document::query()->where($d->only(['inscription_id', 'periode_id']) + ['type' => $d->type, 'version' => $d->version - 1])->value('genere_le'),
        ]);
        $contenu = Pdf::produire('documents.releve', ['pages' => $pages], numeroter: $documents->count() === 1);
        Journal::operation('documents.telecharger_releves', $documents->count() === 1 ? "document:{$ids[0]}" : 'documents', $auteur, nouvelle: ['documents' => $ids]);

        $premier = $pages->first();
        $nom = implode(' ', ['Relevé', $documents->count() === 1 ? $premier['eleve']['matricule'] : $premier['classe'], $premier['periode'], $premier['annee']]);

        return new Fichier($nom, FormatExport::Pdf, $contenu);
    }
}
