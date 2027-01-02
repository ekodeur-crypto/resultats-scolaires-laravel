<?php

namespace App\Livewire\Concerns;

use App\Enums\StatutAnnee;
use App\Models\AnneeScolaire;

/** Année sur laquelle travaillent les écrans, et affichage des refus des opérations. */
trait AnneeDeTravail
{
    use AfficheMessages;

    /** L'année courante ; à défaut, la plus récente qui n'est pas clôturée. */
    private function anneeDeTravail(): ?AnneeScolaire
    {
        return AnneeScolaire::courante() ?? AnneeScolaire::query()
            ->where('statut', '!=', StatutAnnee::Cloturee)->orderByDesc('date_debut')->first();
    }
}
