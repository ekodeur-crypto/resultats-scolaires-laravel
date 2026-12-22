<?php

namespace App\Actions\Concerns;

use App\Enums\StatutEnseignant;
use App\Models\Affectation;
use App\Models\Enseignant;
use Illuminate\Database\Eloquent\Builder;

/** Contrôles communs aux affectations et aux remplacements (RB-ENS-001 à 003). */
trait AffecteEnseignant
{
    use EnregistreAvecAudit, ModifieAnnee;

    private function exigerActif(int $enseignantId): void
    {
        if (Enseignant::query()->findOrFail($enseignantId)->statut !== StatutEnseignant::Actif) {
            $this->refuser('enseignant', 'Cet enseignant est inactif.');
        }
    }

    /** La même personne ne peut pas avoir deux fois la même classe et la même matière en même temps. */
    private function exigerLibre(Affectation $affectation, string $debut, ?string $fin): void
    {
        $existe = Affectation::query()
            ->where($affectation->only(['enseignant_id', 'classe_annuelle_id', 'matiere_id']))
            ->when($affectation->exists, fn (Builder $q) => $q->whereKeyNot($affectation->id))
            ->where(fn (Builder $q) => $q->whereNull('fin')->orWhereDate('fin', '>=', $debut))
            ->when($fin, fn (Builder $q) => $q->whereDate('debut', '<=', $fin))
            ->exists();

        if ($existe) {
            $this->refuser('enseignant', 'Cet enseignant a déjà cette matière dans cette classe à ces dates.');
        }
    }
}
