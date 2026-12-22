<?php

namespace Database\Factories;

use App\Enums\Sexe;
use App\Models\Eleve;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Eleve> */
class EleveFactory extends Factory
{
    protected $model = Eleve::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nom' => fake()->lastName(),
            'prenoms' => fake()->firstName(),
            'matricule' => fake()->unique()->numerify('2026-#####'),
            'date_naissance' => fake()->dateTimeBetween('-18 years', '-10 years')->format('Y-m-d'),
            'sexe' => fake()->randomElement(Sexe::cases()),
        ];
    }
}
