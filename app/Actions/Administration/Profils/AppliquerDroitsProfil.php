<?php

namespace App\Actions\Administration\Profils;

use App\Enums\StatutVersion;
use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Models\VersionProfil;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Transmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\PermissionRegistrar;

/** Met en vigueur un brouillon pour tous les comptes du profil : l'action explicite demandée par RB-ADM-005. */
final class AppliquerDroitsProfil
{
    public function executer(User $auteur, VersionProfil $version): void
    {
        Gate::forUser($auteur)->authorize('profils.modifier');

        DB::transaction(function () use ($auteur, $version): void {
            $profil = ProfilAdministratif::query()->whereKey($version->profil_administratif_id)->lockForUpdate()->firstOrFail();
            $version->refresh();
            Transmission::exiger($version->statut === StatutVersion::Brouillon, 'version', 'Seul un brouillon peut être appliqué.');

            $permissions = $version->permissions()->pluck('name')->all();
            Transmission::validerPourProfils(['administrateur_delegue'], $permissions);

            $role = $profil->role;
            $anciennes = $role->permissions()->pluck('name')->all();

            // L'ancienne version d'abord : la base n'en accepte qu'une appliquée.
            $profil->versions()->where('statut', StatutVersion::Appliquee)->update(['statut' => StatutVersion::Remplacee]);
            $version->update(['statut' => StatutVersion::Appliquee, 'appliquee_le' => now()]);
            $role->permissions()->sync(Transmission::identifiants($permissions));

            Journal::operation('profils.appliquer', "profil:{$profil->id}", $auteur,
                ['permissions' => $anciennes],
                ['version' => $version->numero, 'permissions' => $permissions, 'comptes' => $role->users()->count()],
                $version->motif,
            );
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
