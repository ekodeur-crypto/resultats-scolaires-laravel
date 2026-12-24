<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\GenereDocuments;
use App\Enums\TypeDocument;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Document;
use App\Models\Inscription;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Produit les relevés de notes d'une classe ou d'un élève, pour une période ou une année (F-DOC-002, RB-DOC-001 à 005).
 * Un relevé inchangé n'est pas refait ; s'il change, une nouvelle version s'ajoute et l'ancienne reste. Une année clôturée
 * garde ses relevés possibles : rien de ses données scolaires n'est modifié.
 */
final class GenererReleves
{
    use GenereDocuments;

    /** @return Collection<int, Document> relevés à jour, un par élève que ce compte peut atteindre */
    public function executer(User $auteur, Periode|AnneeScolaire $source, ClasseAnnuelle $classe, ?Inscription $eleve = null): Collection
    {
        return $this->generer($auteur, TypeDocument::Releve, $source, $classe, $eleve);
    }
}
