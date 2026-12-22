<?php

namespace App\Actions\Administration\Profils;

use App\Models\ProfilAdministratif;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** Copie un profil sous un autre nom, avec ses droits en vigueur ou, à défaut, son brouillon (MP-001 § 4.1). */
final class DupliquerProfil
{
    public function __construct(private readonly CreerProfil $creerProfil) {}

    public function executer(User $auteur, ProfilAdministratif $modele, string $nom): ProfilAdministratif
    {
        Gate::forUser($auteur)->authorize('profils.creer');
        $version = $modele->versionAppliquee()->first() ?? $modele->versions()->latest('numero')->first();

        return $this->creerProfil->executer($auteur, $nom, $modele->description, $version?->permissions()->pluck('name')->all() ?? []);
    }
}
