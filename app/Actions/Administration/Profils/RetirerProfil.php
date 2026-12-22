<?php

namespace App\Actions\Administration\Profils;

use App\Models\Perimetre;
use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Cible;
use App\Support\Autorisation\Transmission;
use Illuminate\Support\Facades\DB;

/** Retire un profil administratif et ferme ses périmètres, qui restent dans l'historique (MP-001 § 4.1). */
final class RetirerProfil
{
    public function executer(User $auteur, User $compte, ProfilAdministratif $profil, ?string $motif = null): void
    {
        $ouverts = $compte->perimetres()->where('role_id', $profil->role_id)->whereNull('revoque_le')->get();
        $cibles = $ouverts->map(fn (Perimetre $p): Cible => Cible::de($p))->all();
        Transmission::autoriser($auteur, 'permissions.attribuer', $compte, $profil->role->permissions()->pluck('name')->all(), $cibles, today());
        Transmission::exiger($compte->roles()->whereKey($profil->role_id)->exists(), 'profil', 'Ce compte ne porte pas ce profil.');

        DB::transaction(function () use ($auteur, $compte, $profil, $ouverts, $cibles, $motif): void {
            $compte->removeRole($profil->role);
            $ouverts->each(fn (Perimetre $p) => $p->update(['revoque_le' => now()]));

            Journal::operation('profils.retirer', "utilisateur:{$compte->id}", $auteur,
                ancienne: ['profil' => $profil->nom, 'perimetres' => Transmission::libelles($cibles)], motif: $motif);
        });

        $compte->unsetRelations();
    }
}
