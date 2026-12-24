<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\ExporteTableau;
use App\Enums\FormatExport;
use App\Models\Classement;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Documents\Fichier;
use App\Support\Documents\Listes;

/** Classement d’une classe, d’un niveau ou d’une série (F-DOC-003). */
final class ExporterClassement
{
    use ExporteTableau;

    public function executer(User $auteur, Classement $classement, FormatExport $format): Fichier
    {
        Autorisation::exiger($auteur, 'documents.generer_listes', $classement);
        Autorisation::exiger($auteur, 'resultats.consulter_classements', $classement);

        return $this->exporter($auteur, Listes::classement($classement), $format, 'documents.generer_listes', "classement:{$classement->id}");
    }
}
