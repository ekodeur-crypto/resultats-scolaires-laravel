<?php

namespace App\Actions\Publication;

use App\Actions\Concerns\RefuseOperation;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use App\Support\Documents\Fichier;
use App\Support\Documents\PdfReleves;
use App\Support\Publication\ResultatsPublies;
use Illuminate\Auth\Access\AuthorizationException;

/** L'élève et ses parents téléchargent le relevé publié, sans le rang si l'école ne l'a pas publié (RB-DOC-006, AUT-004 à 006). */
final class TelechargerRelevePublie
{
    use RefuseOperation;

    public function executer(User $auteur, int $id): Fichier
    {
        $publie = ResultatsPublies::lire($auteur, $id);

        if (! Autorisation::peut($auteur, 'documents.consulter_les_siens', $publie) && ! Autorisation::peut($auteur, 'documents.consulter_enfants', $publie)) {
            throw new AuthorizationException('Vous n’avez pas ce droit ici.');
        }

        if ($publie->document === null) {
            $this->refuser('document', 'Aucun relevé pour un seul examen : il viendra avec le trimestre.');
        }

        $fichier = PdfReleves::produire(collect([$publie->document]), $publie->publicationClasse->publication->avec_rang);
        Journal::operation('documents.telecharger_releves', "document:{$publie->document_id}", $auteur);

        return $fichier;
    }
}
