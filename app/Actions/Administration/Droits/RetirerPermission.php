<?php

namespace App\Actions\Administration\Droits;

use App\Models\Perimetre;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Cible;
use App\Support\Autorisation\Transmission;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/** Retire une permission complémentaire et ferme ses périmètres (F-ADM-004, MP-001 § 4.3). */
final class RetirerPermission
{
    public function executer(User $auteur, User $compte, string $permission, ?string $motif = null): void
    {
        $droit = Permission::findByName($permission, 'web');
        $ouverts = $compte->perimetres()->where('permission_id', $droit->id)->whereNull('revoque_le')->get();
        $cibles = $ouverts->map(fn (Perimetre $p): Cible => Cible::de($p))->all();
        Transmission::autoriser($auteur, 'permissions.attribuer', $compte, [$permission], $cibles, today());
        Transmission::exiger($compte->permissions()->whereKey($droit->id)->exists(), 'permissions', 'Ce compte n’a pas cette permission à titre individuel.');

        DB::transaction(function () use ($auteur, $compte, $permission, $droit, $ouverts, $cibles, $motif): void {
            $compte->revokePermissionTo($droit);
            $ouverts->each(fn (Perimetre $p) => $p->update(['revoque_le' => now()]));

            Journal::operation('permissions.retirer', "utilisateur:{$compte->id}", $auteur,
                ancienne: ['permission' => $permission, 'perimetres' => Transmission::libelles($cibles)], motif: $motif);
        });

        $compte->unsetRelations();
    }
}
