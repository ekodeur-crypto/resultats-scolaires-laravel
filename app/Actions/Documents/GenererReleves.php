<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\ProduitReleves;
use App\Actions\Concerns\RefuseOperation;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Document;
use App\Models\Inscription;
use App\Models\Periode;
use App\Models\Resultat;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Documents\ContenuReleve;
use App\Support\Resultats\ControleCalcul;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Produit les relevés de notes d'une classe ou d'un élève, pour une période ou une année (F-DOC-002, RB-DOC-001 à 005).
 * Un relevé inchangé n'est pas refait ; s'il change, une nouvelle version s'ajoute et l'ancienne reste. Une année clôturée
 * garde ses relevés possibles : rien de ses données scolaires n'est modifié.
 */
final class GenererReleves
{
    use ProduitReleves, RefuseOperation;

    /** @return Collection<int, Document> relevés à jour, un par élève que ce compte peut atteindre */
    public function executer(User $auteur, Periode|AnneeScolaire $source, ClasseAnnuelle $classe, ?Inscription $eleve = null): Collection
    {
        Autorisation::exiger($auteur, 'documents.generer_releves');

        return DB::transaction(function () use ($auteur, $source, $classe, $eleve): Collection {
            // Verrou : deux générations en même temps passent l'une après l'autre.
            ClasseAnnuelle::query()->lockForUpdate()->findOrFail($classe->id);
            $calcul = SourceCalcul::de($source)->officiel($classe);
            $resultats = $calcul === null ? collect() : Autorisation::limiter(Resultat::query()->where('calcul_id', $calcul->id), $auteur, 'documents.generer_releves')
                ->when($eleve, fn ($q) => $q->where('inscription_id', $eleve->id))->with(ContenuReleve::relations())->orderBy('id')->get();

            if ($resultats->isEmpty()) {
                // Hors de son périmètre, un compte n'apprend pas si des résultats existent (SEC-003).
                Autorisation::peut($auteur, 'documents.generer_releves', $classe) && ($eleve === null || Autorisation::peut($auteur, 'documents.generer_releves', $eleve))
                    ? $this->refuser('calcul', 'Validez d’abord les résultats de cette classe.')
                    : throw new AuthorizationException('Vous n’avez pas ce droit ici.');
            }

            if (ControleCalcul::perime($calcul)) {
                $this->refuser('calcul', 'Des notes ou des règles ont changé depuis ces résultats : refaites le calcul.');
            }

            return $this->produireReleves($auteur, $calcul, $resultats);
        });
    }
}
