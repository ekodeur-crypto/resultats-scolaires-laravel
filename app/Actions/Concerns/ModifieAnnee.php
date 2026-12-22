<?php

namespace App\Actions\Concerns;

use App\Enums\StatutAnnee;
use App\Models\AnneeScolaire;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Toute écriture dans une année passe ici : une année clôturée se consulte mais ne se modifie pas (RB-ANN-007). */
trait ModifieAnnee
{
    /**
     * Relit et verrouille l'année, puis exécute l'opération dans la même transaction.
     *
     * @template T
     *
     * @param  Closure(AnneeScolaire): T  $operation
     * @return T
     */
    private function dansAnnee(int $anneeId, Closure $operation): mixed
    {
        return DB::transaction(function () use ($anneeId, $operation): mixed {
            $annee = AnneeScolaire::query()->lockForUpdate()->findOrFail($anneeId);

            if ($annee->statut === StatutAnnee::Cloturee) {
                $this->refuser('annee', 'Cette année est clôturée : elle ne se modifie plus.');
            }

            return $operation($annee);
        });
    }

    private function refuser(string $champ, string $message): never
    {
        throw ValidationException::withMessages([$champ => $message]);
    }
}
