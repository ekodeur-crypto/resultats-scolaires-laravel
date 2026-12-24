<?php

namespace App\Support\Bulletins;

use App\Enums\FormatExport;
use App\Models\Document;
use App\Support\Documents\Fichier;
use App\Support\Documents\Identite;
use App\Support\Documents\Pdf;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Transforme le contenu figé d'un bulletin en page : la même vue pour l'aperçu à l'écran et le PDF (RB-DOC-007, décision 0017). */
final class RenduBulletin
{
    /**
     * @param  Collection<int, Document>  $documents
     * @param  ?Closure(array<string, mixed>): array<string, mixed>  $filtre  retire ce que le lecteur ne doit pas voir
     */
    public static function pdf(Collection $documents, ?Closure $filtre = null): Fichier
    {
        if ($documents->contains(fn (Document $d): bool => ! $d->estIntact())) {
            throw ValidationException::withMessages(['documents' => 'Le contenu d’un bulletin a été modifié hors de la plateforme : il n’est plus valable.']);
        }

        $pages = $documents->map(function (Document $d) use ($filtre): array {
            $contenu = $filtre === null ? $d->donnees() : $filtre($d->donnees());

            return [...$contenu, 'version' => $d->version, 'etabli_le' => $d->genere_le->format('d/m/Y')];
        })->values()->all();
        $nom = implode(' ', ['Bulletin', count($pages) === 1 ? $pages[0]['eleve']['matricule'] : $pages[0]['classe'], $pages[0]['periode'], $pages[0]['annee']]);

        return new Fichier($nom, FormatExport::Pdf, Pdf::produire('documents.bulletin', self::donnees($pages), numeroter: false));
    }

    /**
     * @param  list<array<string, mixed>>  $pages
     * @return array<string, mixed>
     */
    public static function donnees(array $pages, bool $ecran = false): array
    {
        $logos = [];

        foreach ($pages as $page) {
            $chemin = $page['etablissement']['logo'] ?? null;
            $logos[(string) $chemin] ??= $page['logo'] ?? Identite::logo($chemin);
        }

        return ['pages' => $pages, 'logos' => $logos, 'ecran' => $ecran];
    }
}
