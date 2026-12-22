<?php

namespace App\Actions\Administration\Droits;

use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Cible;
use App\Support\Autorisation\Transmission;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/** Accorde une permission complémentaire, explicite et limitée à un périmètre (F-ADM-004, MP-001 § 4.3). */
final class AttribuerPermission
{
    /** @param  list<Cible>  $cibles */
    public function executer(User $auteur, User $compte, string $permission, array $cibles, ?CarbonInterface $fin = null, ?string $motif = null): void
    {
        Transmission::autoriser($auteur, 'permissions.attribuer', $compte, [$permission], $cibles, $fin);
        Transmission::valider($compte, $cibles, now(), $fin);
        Transmission::validerPourCompte($compte, [$permission]);

        DB::transaction(function () use ($auteur, $compte, $permission, $cibles, $fin, $motif): void {
            $droit = Permission::findByName($permission, 'web');
            $compte->givePermissionTo($droit);
            Transmission::ouvrir($compte, ['permission_id' => $droit->id], $cibles, now(), $fin, $motif);

            Journal::operation('permissions.attribuer', "utilisateur:{$compte->id}", $auteur, nouvelle: [
                'permission' => $permission, 'perimetres' => Transmission::libelles($cibles), 'fin' => $fin?->toDateString(),
            ], motif: $motif);
        });

        $compte->unsetRelations();
    }
}
