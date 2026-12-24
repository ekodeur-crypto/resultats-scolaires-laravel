<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\GenereDocuments;
use App\Enums\TypeDocument;
use App\Models\ClasseAnnuelle;
use App\Models\Document;
use App\Models\Inscription;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Produit les bulletins d'une classe ou d'un élève pour un trimestre ou un semestre, avec le modèle de l'école
 * (F-DOC-001, RB-DOC-001 à 005, REC-019). Un bulletin inchangé n'est pas refait ; sinon une version s'ajoute.
 */
final class GenererBulletins
{
    use GenereDocuments;

    /** @return Collection<int, Document> bulletins à jour, un par élève que ce compte peut atteindre */
    public function executer(User $auteur, Periode $periode, ClasseAnnuelle $classe, ?Inscription $eleve = null): Collection
    {
        return $this->generer($auteur, TypeDocument::Bulletin, $periode, $classe, $eleve);
    }
}
