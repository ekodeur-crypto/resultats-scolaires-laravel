<?php

namespace App\Actions\Concerns;

use App\Enums\StatutExamen;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use Closure;

/** Toute écriture dans une feuille de notes passe ici : une classe et une épreuve (F-NOT-007, RB-ANN-007). */
trait ModifieFeuille
{
    use EnregistreAvecAudit, ModifieAnnee;

    /**
     * Verrouille l'année, l'examen et la feuille, dans cet ordre.
     *
     * @template T
     *
     * @param  Closure(EpreuveClasse, Examen): T  $operation
     * @param  bool  $memeClos  une correction ou une anomalie reste possible après la clôture
     * @return T
     */
    private function dansFeuille(EpreuveClasse $feuille, Closure $operation, bool $memeClos = false): mixed
    {
        return $this->dansAnnee($feuille->examen->annee_scolaire_id, function () use ($feuille, $operation, $memeClos): mixed {
            $examen = Examen::query()->lockForUpdate()->findOrFail($feuille->examen_id);

            if ($examen->statut !== StatutExamen::Ouvert && ! ($memeClos && $examen->statut === StatutExamen::Clos)) {
                $this->refuser('examen', 'Cet examen n’est pas ouvert : ses notes ne se modifient pas.');
            }

            $actuelle = EpreuveClasse::query()->with('epreuve')->lockForUpdate()->findOrFail($feuille->id);

            if (! $actuelle->active || ! $actuelle->epreuve->active) {
                $this->refuser('epreuve', 'Cette épreuve est retirée de l’examen.');
            }

            if ($actuelle->epreuve->date->isAfter(today())) {
                $this->refuser('epreuve', 'Cette épreuve n’a pas encore eu lieu.');
            }

            return $operation($actuelle, $examen);
        });
    }
}
