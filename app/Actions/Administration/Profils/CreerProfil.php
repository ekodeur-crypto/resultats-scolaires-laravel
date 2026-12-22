<?php

namespace App\Actions\Administration\Profils;

use App\Enums\StatutVersion;
use App\Models\ProfilAdministratif;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Transmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/** Crée un profil administratif ; ses droits restent un brouillon jusqu’à AppliquerDroitsProfil (F-ADM-003, RB-ADM-005). */
final class CreerProfil
{
    /** @param  list<string>  $permissions */
    public function executer(User $auteur, string $nom, ?string $description, array $permissions): ProfilAdministratif
    {
        Gate::forUser($auteur)->authorize('profils.creer');
        $permissions = array_values(array_unique($permissions));
        Transmission::validerPourProfils(['administrateur_delegue'], $permissions);
        $nom = ModifierProfil::nomValide($nom);

        return DB::transaction(function () use ($auteur, $nom, $description, $permissions): ProfilAdministratif {
            $role = Role::create(['name' => ProfilAdministratif::PREFIXE_ROLE.Str::lower((string) Str::ulid()), 'guard_name' => 'web']);
            $profil = ProfilAdministratif::query()->create(['role_id' => $role->id, 'nom' => $nom, 'description' => $description]);
            $profil->versions()->create(['numero' => 1, 'statut' => StatutVersion::Brouillon])
                ->permissions()->sync(Transmission::identifiants($permissions));

            Journal::operation('profils.creer', "profil:{$profil->id}", $auteur, nouvelle: [
                'nom' => $nom, 'description' => $description, 'version' => 1, 'permissions' => $permissions,
            ]);

            return $profil;
        });
    }
}
