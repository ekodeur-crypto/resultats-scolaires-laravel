<?php

namespace App\Actions\Concerns;

use App\Enums\TypeDocument;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Document;
use App\Models\Inscription;
use App\Models\Periode;
use App\Models\Resultat;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use App\Support\Bulletins\ContenuBulletin;
use App\Support\Bulletins\RenduBulletin;
use App\Support\Documents\ContenuReleve;
use App\Support\Documents\Fichier;
use App\Support\Documents\PdfReleves;
use App\Support\Resultats\ControleCalcul;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Règles communes aux relevés et aux bulletins : résultats validés et à jour, élèves de son périmètre (RB-DOC-001 à 006, SEC-003). */
trait GenereDocuments
{
    use ProduitDocuments, RefuseOperation;

    /** Limite technique : au-delà, le PDF ne tiendrait plus dans la mémoire que Pdf demande. Une grande classe se fait en deux fois. */
    private const MAXIMUM = 30;

    /** @return Collection<int, Document> documents à jour, un par élève que ce compte peut atteindre */
    private function generer(User $auteur, TypeDocument $type, Periode|AnneeScolaire $source, ClasseAnnuelle $classe, ?Inscription $eleve): Collection
    {
        $permission = "documents.generer_{$type->value}s";
        Autorisation::exiger($auteur, $permission);

        return DB::transaction(function () use ($auteur, $type, $permission, $source, $classe, $eleve): Collection {
            // Verrou : deux générations en même temps passent l'une après l'autre.
            ClasseAnnuelle::query()->lockForUpdate()->findOrFail($classe->id);
            $calcul = SourceCalcul::de($source)->officiel($classe);
            $resultats = $calcul === null ? collect() : Autorisation::limiter(Resultat::query()->where('calcul_id', $calcul->id), $auteur, $permission)
                ->when($eleve, fn ($q) => $q->where('inscription_id', $eleve->id))->with($type === TypeDocument::Bulletin ? ContenuBulletin::relations() : ContenuReleve::relations())->orderBy('id')->get();

            if ($resultats->isEmpty()) {
                // Hors de son périmètre, un compte n'apprend pas si des résultats existent (SEC-003).
                Autorisation::peut($auteur, $permission, $classe) && ($eleve === null || Autorisation::peut($auteur, $permission, $eleve))
                    ? $this->refuser('calcul', 'Validez d’abord les résultats de cette classe.')
                    : throw new AuthorizationException('Vous n’avez pas ce droit ici.');
            }

            if (ControleCalcul::perime($calcul)) {
                $this->refuser('calcul', 'Des notes ou des règles ont changé depuis ces résultats : refaites le calcul.');
            }

            return $this->produire($auteur, $type, $calcul, $resultats);
        });
    }

    /** @param  list<int>  $ids */
    private function telecharger(User $auteur, TypeDocument $type, array $ids): Fichier
    {
        $permission = "documents.generer_{$type->value}s";
        $ids = array_values(array_unique($ids));

        if ($ids === [] || count($ids) > self::MAXIMUM) {
            $this->refuser('documents', 'Choisissez entre 1 et '.self::MAXIMUM.' documents.');
        }

        $documents = Autorisation::limiter(Document::query(), $auteur, $permission)
            ->where('type', $type)->whereKey($ids)->get()->sortBy(fn (Document $d): int => (int) array_search($d->id, $ids, true))->values();

        // Un seul document hors de ses droits, et rien ne sort.
        if ($documents->count() !== count($ids)) {
            throw new AuthorizationException('Vous n’avez pas ce droit ici.');
        }

        $fichier = $type === TypeDocument::Bulletin ? RenduBulletin::pdf($documents) : PdfReleves::produire($documents);
        Journal::operation("documents.telecharger_{$type->value}s", $documents->count() === 1 ? "document:{$ids[0]}" : 'documents', $auteur, nouvelle: ['documents' => $ids]);

        return $fichier;
    }
}
