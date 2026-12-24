<?php

namespace App\Actions\Concerns;

use App\Enums\TypeDocument;
use App\Models\Calcul;
use App\Models\Document;
use App\Models\Resultat;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Documents\ContenuReleve;
use Illuminate\Support\Collection;

/** Ajoute une version du relevé quand son contenu a changé, sinon rend la dernière (RB-DOC-004, RB-DOC-005). */
trait ProduitReleves
{
    /**
     * @param  Collection<int, Resultat>  $resultats
     * @return Collection<int, Document>
     */
    private function produireReleves(User $auteur, Calcul $calcul, Collection $resultats): Collection
    {
        $contenus = new ContenuReleve($calcul);

        return $resultats->map(function (Resultat $resultat) use ($auteur, $calcul, $contenus): Document {
            $cle = ['type' => TypeDocument::Releve, 'inscription_id' => $resultat->inscription_id, 'periode_id' => $calcul->periode_id];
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
            Journal::operation('documents.generer_releves', "document:{$document->id}", $auteur,
                $dernier === null ? null : ['version' => $dernier->version], ['version' => $document->version, 'resultat_id' => $resultat->id]);

            return $document;
        });
    }
}
