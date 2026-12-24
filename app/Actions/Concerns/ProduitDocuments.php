<?php

namespace App\Actions\Concerns;

use App\Enums\TypeDocument;
use App\Models\Calcul;
use App\Models\Document;
use App\Models\Resultat;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Bulletins\ContenuBulletin;
use App\Support\Documents\ContenuReleve;
use Illuminate\Support\Collection;

/** Ajoute une version du relevé ou du bulletin quand son contenu a changé, sinon rend la dernière (RB-DOC-004, RB-DOC-005). */
trait ProduitDocuments
{
    /**
     * @param  Collection<int, Resultat>  $resultats
     * @return Collection<int, Document>
     */
    private function produire(User $auteur, TypeDocument $type, Calcul $calcul, Collection $resultats): Collection
    {
        $contenus = $type === TypeDocument::Bulletin ? new ContenuBulletin($calcul) : new ContenuReleve($calcul);

        return $resultats->map(function (Resultat $resultat) use ($auteur, $type, $calcul, $contenus): Document {
            $cle = ['type' => $type, 'inscription_id' => $resultat->inscription_id, 'periode_id' => $calcul->periode_id];
            $contenu = json_encode($contenus->pour($resultat), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $empreinte = hash('sha256', $contenu);
            $dernier = Document::query()->where($cle)->orderByDesc('version')->first();

            if ($dernier?->empreinte === $empreinte) {
                return $dernier;
            }

            $document = Document::query()->create([
                ...$cle, 'resultat_id' => $resultat->id, 'version' => ($dernier->version ?? 0) + 1,
                'contenu' => $contenu, 'empreinte' => $empreinte, 'genere_par_id' => $auteur->id, 'genere_le' => now(),
            ]);
            Journal::operation("documents.generer_{$type->value}s", "document:{$document->id}", $auteur,
                $dernier === null ? null : ['version' => $dernier->version], ['version' => $document->version, 'resultat_id' => $resultat->id]);

            return $document;
        });
    }
}
