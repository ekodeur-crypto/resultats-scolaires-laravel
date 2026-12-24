<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\GenereDocuments;
use App\Enums\TypeDocument;
use App\Models\User;
use App\Support\Documents\Fichier;

/** Relevés en PDF, un par page, à partir du contenu figé (F-DOC-005, RB-DOC-006, RB-DOC-007, AUT-012). */
final class TelechargerReleves
{
    use GenereDocuments;

    /** @param  list<int>  $ids */
    public function executer(User $auteur, array $ids): Fichier
    {
        return $this->telecharger($auteur, TypeDocument::Releve, $ids);
    }
}
