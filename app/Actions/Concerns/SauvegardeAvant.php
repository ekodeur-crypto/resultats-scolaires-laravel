<?php

namespace App\Actions\Concerns;

use App\Enums\OperationCritique;
use App\Enums\OrigineSauvegarde;
use App\Models\ReglageSauvegarde;
use App\Models\User;
use App\Support\Sauvegardes\Fabrique;

/** Sauvegarde préalable d'une opération critique ; si elle échoue, l'opération n'a pas lieu (F-SAU-002, RB-SAU-002). */
trait SauvegardeAvant
{
    use RefuseOperation;

    /** À appeler avant d'ouvrir la transaction de l'opération. */
    private function sauvegarderAvant(User $auteur, OperationCritique $operation): void
    {
        if (! ReglageSauvegarde::actuel()->precede($operation)) {
            return;
        }

        $sauvegarde = Fabrique::creer(OrigineSauvegarde::AvantOperation, $auteur, $operation);

        if (! $sauvegarde->utilisable()) {
            $this->refuser('sauvegarde', "La sauvegarde préalable a échoué, rien n’a changé. {$sauvegarde->erreur}");
        }
    }
}
