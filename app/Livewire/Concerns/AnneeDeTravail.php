<?php

namespace App\Livewire\Concerns;

use App\Enums\StatutAnnee;
use App\Models\AnneeScolaire;
use Closure;
use Illuminate\Validation\ValidationException;

/** Année sur laquelle travaillent les écrans, et affichage des refus des opérations. */
trait AnneeDeTravail
{
    /** L'année courante ; à défaut, la plus récente qui n'est pas clôturée. */
    private function anneeDeTravail(): ?AnneeScolaire
    {
        return AnneeScolaire::courante() ?? AnneeScolaire::query()
            ->where('statut', '!=', StatutAnnee::Cloturee)->orderByDesc('date_debut')->first();
    }

    /** Les champs des opérations ne portent pas les noms de ceux de l'écran : tous les refus vont sous « general ». */
    private function executerOperation(Closure $operation): void
    {
        try {
            $operation();
        } catch (ValidationException $e) {
            $messages = [];

            foreach ($e->errors() as $champ => $textes) {
                foreach ($textes as $texte) {
                    $messages[] = str_replace('_', ' ', $champ).' : '.$texte;
                }
            }

            throw ValidationException::withMessages(['general' => $messages]);
        }
    }
}
