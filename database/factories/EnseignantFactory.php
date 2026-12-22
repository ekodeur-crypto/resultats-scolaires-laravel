<?php

namespace Database\Factories;

use App\Enums\StatutEnseignant;
use App\Models\Enseignant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Enseignant> */
class EnseignantFactory extends Factory
{
    protected $model = Enseignant::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nom' => fake()->lastName(),
            'prenoms' => fake()->firstName(),
            'statut' => StatutEnseignant::Actif,
        ];
    }
}
