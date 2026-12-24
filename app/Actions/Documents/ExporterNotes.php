<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\ExporteTableau;
use App\Enums\FormatExport;
use App\Models\ClasseAnnuelle;
use App\Models\Examen;
use App\Models\Matiere;
use App\Models\Periode;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Documents\Fichier;
use App\Support\Documents\Listes;
use Illuminate\Auth\Access\AuthorizationException;

/** Notes validées d’une classe, pour un examen ou une période, dans une matière ou toutes (F-DOC-003, SEC-010). */
final class ExporterNotes
{
    use ExporteTableau;

    public function executer(User $auteur, Examen|Periode $source, ClasseAnnuelle $classe, ?Matiere $matiere, FormatExport $format): Fichier
    {
        Autorisation::exiger($auteur, 'documents.generer_listes', $classe);

        if ($source->annee_scolaire_id !== $classe->annee_scolaire_id) {
            $this->refuser('classe', 'Cette classe n’est pas de cette année.');
        }

        // Une matière hors de ses droits et une classe sans épreuve donnent la même réponse.
        $tableau = Listes::notes($auteur, $source, $classe, $matiere) ?? throw new AuthorizationException('Aucune note à exporter ici.');

        if ($tableau->lignes === []) {
            $this->refuser('notes', 'Aucune note n’est encore validée.');
        }

        return $this->exporter($auteur, $tableau, $format, 'documents.generer_listes', "classe_annuelle:{$classe->id}");
    }
}
