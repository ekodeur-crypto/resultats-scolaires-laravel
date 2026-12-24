<?php

namespace App\Actions\Concerns;

use App\Enums\OperationCritique;
use App\Enums\OrigineSauvegarde;
use App\Models\ReglageSauvegarde;
use App\Models\User;
use App\Support\Sauvegardes\Fabrique;
use Closure;
use Illuminate\Support\Facades\DB;

/** Sauvegarde préalable d'une opération critique ; si elle échoue, l'opération n'a pas lieu (F-SAU-002, RB-SAU-002). */
trait SauvegardeAvant
{
    use RefuseOperation;

    /**
     * À appeler avant d'ouvrir la transaction de l'opération.
     *
     * @param  ?Closure(): mixed  $essai  l'opération elle-même, jouée puis annulée : refusée, elle ne crée aucune sauvegarde
     */
    private function sauvegarderAvant(User $auteur, OperationCritique $operation, ?Closure $essai = null): void
    {
        if (! ReglageSauvegarde::actuel()->precede($operation)) {
            return;
        }

        if ($essai !== null) {
            DB::beginTransaction();

            try {
                $essai();
            } finally {
                DB::rollBack();
            }
        }

        $sauvegarde = Fabrique::creer(OrigineSauvegarde::AvantOperation, $auteur, $operation);

        if (! $sauvegarde->utilisable()) {
            $this->refuser('sauvegarde', "La sauvegarde préalable a échoué, rien n’a changé. {$sauvegarde->erreur}");
        }
    }
}
