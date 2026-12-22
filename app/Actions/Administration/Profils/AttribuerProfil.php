<?php

namespace App\Actions\Administration\Profils;

use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Cible;
use App\Support\Autorisation\Transmission;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Donne un profil administratif à un membre du personnel, dans un périmètre (F-ADM-003, F-ADM-004, MP-001 § 4.1). */
final class AttribuerProfil
{
    /** @param  list<Cible>  $cibles */
    public function executer(User $auteur, User $compte, ProfilAdministratif $profil, array $cibles, ?CarbonInterface $fin = null, ?string $motif = null): void
    {
        $permissions = $profil->versionAppliquee()->first()?->permissions()->pluck('name')->all() ?? [];
        Transmission::autoriser($auteur, 'permissions.attribuer', $compte, $permissions, $cibles, $fin);

        $actuel = $compte->fresh('roles');

        // Ouvrir l'administration à un compte qui n'y était pas revient à créer un administrateur (AUT-009).
        if (! $actuel->estAdministratif() && ! Autorisation::detientEnPropre($auteur->fresh(), 'utilisateurs.creer_administrateur')) {
            throw new AuthorizationException('Vous ne pouvez pas créer un administrateur.');
        }

        Transmission::valider($compte, $cibles, now(), $fin);
        Transmission::exiger($profil->fresh()->actif && $permissions !== [], 'profil', 'Ce profil est désactivé ou ses droits ne sont pas encore appliqués.');
        Transmission::exiger(
            $actuel->roles->isEmpty() || $actuel->estAdministratif() || $actuel->hasRole('enseignant'),
            'compte',
            'Un profil administratif se donne à un membre du personnel.',
        );

        DB::transaction(function () use ($auteur, $compte, $profil, $cibles, $fin, $motif): void {
            $compte->assignRole($profil->role);
            Transmission::ouvrir($compte, ['role_id' => $profil->role_id], $cibles, now(), $fin, $motif);

            Journal::operation('profils.attribuer', "utilisateur:{$compte->id}", $auteur, nouvelle: [
                'profil' => $profil->nom, 'perimetres' => Transmission::libelles($cibles), 'fin' => $fin?->toDateString(),
            ], motif: $motif);
        });

        $compte->unsetRelations();
    }
}
