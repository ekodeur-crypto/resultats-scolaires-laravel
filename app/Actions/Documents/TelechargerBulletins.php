<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\GenereDocuments;
use App\Enums\TypeDocument;
use App\Models\User;
use App\Support\Documents\Fichier;

/** Bulletins en PDF, un élève par page, à partir du contenu figé (F-DOC-001, F-DOC-005, RB-DOC-006, RB-DOC-007). */
final class TelechargerBulletins
{
    use GenereDocuments;

    /** @param  list<int>  $ids */
    public function executer(User $auteur, array $ids): Fichier
    {
        return $this->telecharger($auteur, TypeDocument::Bulletin, $ids);
    }
}
