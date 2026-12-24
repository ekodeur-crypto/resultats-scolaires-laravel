<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\ExporteTableau;
use App\Enums\FormatExport;
use App\Enums\StatutCalcul;
use App\Models\Calcul;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Documents\Fichier;
use App\Support\Documents\Listes;

/** Moyennes validées de toute une classe (F-DOC-003, RB-DOC-001). */
final class ExporterRecapitulatif
{
    use ExporteTableau;

    public function executer(User $auteur, Calcul $calcul, FormatExport $format): Fichier
    {
        Autorisation::exiger($auteur, 'resultats.exporter', $calcul);
        Autorisation::exiger($auteur, 'resultats.consulter', $calcul);

        if ($calcul->statut !== StatutCalcul::Valide) {
            $this->refuser('calcul', 'Seuls des résultats validés s’exportent.');
        }

        return $this->exporter($auteur, Listes::recapitulatif($calcul), $format, 'resultats.exporter', "calcul:{$calcul->id}");
    }
}
