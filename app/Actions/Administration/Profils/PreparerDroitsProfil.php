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

/** Prépare de nouveaux droits en brouillon : les comptes qui portent le profil ne changent pas (RB-ADM-005, MCD H2). */
final class PreparerDroitsProfil
{
    /** @param  list<string>  $permissions */
    public function executer(User $auteur, ProfilAdministratif $profil, array $permissions, ?string $motif = null): VersionProfil
    {
        Gate::forUser($auteur)->authorize('profils.modifier');
        $permissions = array_values(array_unique($permissions));
        Transmission::validerPourProfils(['administrateur_delegue'], $permissions);

        return DB::transaction(function () use ($auteur, $profil, $permissions, $motif): VersionProfil {
            ProfilAdministratif::query()->whereKey($profil->id)->lockForUpdate()->firstOrFail();

            $version = $profil->versions()->where('statut', StatutVersion::Brouillon)->latest('numero')->first()
                ?? $profil->versions()->create(['numero' => 1 + (int) $profil->versions()->max('numero'), 'statut' => StatutVersion::Brouillon]);

            $anciennes = $version->permissions()->pluck('name')->all();
            $version->update(['motif' => $motif]);
            $version->permissions()->sync(Transmission::identifiants($permissions));

            Journal::operation('profils.preparer', "profil:{$profil->id}", $auteur,
                ['version' => $version->numero, 'permissions' => $anciennes],
                ['version' => $version->numero, 'permissions' => $permissions],
                $motif,
            );

            return $version;
        });
    }
}
