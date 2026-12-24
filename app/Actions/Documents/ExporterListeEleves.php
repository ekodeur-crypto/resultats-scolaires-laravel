<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\ExporteTableau;
use App\Enums\FormatExport;
use App\Models\ClasseAnnuelle;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Documents\Fichier;
use App\Support\Documents\Listes;

/** Liste des élèves inscrits dans une classe (F-DOC-003, AUT-012). */
final class ExporterListeEleves
{
    use ExporteTableau;

    public function executer(User $auteur, ClasseAnnuelle $classe, FormatExport $format): Fichier
    {
        Autorisation::exiger($auteur, 'documents.generer_listes', $classe);
        Autorisation::exiger($auteur, 'eleves.consulter', $classe);

        return $this->exporter($auteur, Listes::eleves($classe), $format, 'documents.generer_listes', "classe_annuelle:{$classe->id}");
    }
}
