<?php

namespace Database\Factories;

use App\Enums\StatutVersion;
use App\Models\ProfilAdministratif;
use App\Models\VersionProfil;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VersionProfil> */
class VersionProfilFactory extends Factory
{
    protected $model = VersionProfil::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'profil_administratif_id' => ProfilAdministratif::factory(),
            'numero' => 1,
            'statut' => StatutVersion::Brouillon,
        ];
    }

    public function appliquee(): static
    {
        return $this->state(fn (): array => ['statut' => StatutVersion::Appliquee, 'appliquee_le' => now()]);
    }
}
