<?php

namespace Database\Factories;

use App\Enums\StatutAnnee;
use App\Enums\TypeOperationAnnee;
use App\Models\AnneeScolaire;
use App\Models\OperationAnnee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OperationAnnee> */
class OperationAnneeFactory extends Factory
{
    protected $model = OperationAnnee::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'annee_scolaire_id' => AnneeScolaire::factory(),
            'user_id' => User::factory(),
            'operation' => TypeOperationAnnee::Activation,
            'statut_avant' => StatutAnnee::EnPreparation,
            'statut_apres' => StatutAnnee::Active,
            'effectuee_le' => now(),
        ];
    }
}
