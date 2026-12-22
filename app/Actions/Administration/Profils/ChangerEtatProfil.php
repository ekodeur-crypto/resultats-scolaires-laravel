<?php

namespace App\Actions\Administration\Profils;

use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Support\Audit\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Active ou désactive un profil. Désactivé, il ne donne plus aucun droit mais garde son historique (MP-001 § 4.1). */
final class ChangerEtatProfil
{
    public function executer(User $auteur, ProfilAdministratif $profil, bool $actif, ?string $motif = null): void
    {
        Gate::forUser($auteur)->authorize('profils.modifier');

        DB::transaction(function () use ($auteur, $profil, $actif, $motif): void {
            $profil->refresh();

            if ($profil->actif === $actif) {
                return;
            }

            $profil->update(['actif' => $actif]);
            Journal::operation($actif ? 'profils.activer' : 'profils.desactiver', "profil:{$profil->id}", $auteur,
                ['actif' => ! $actif], ['actif' => $actif], $motif);
        });
    }
}
