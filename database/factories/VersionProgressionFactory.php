<?php

namespace Database\Factories;

use App\Enums\ValeurComparee;
use App\Models\User;
use App\Models\VersionProgression;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VersionProgression> */
class VersionProgressionFactory extends Factory
{
    protected $model = VersionProgression::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'version' => fake()->unique()->numberBetween(1, 100000),
            'valeur_comparee' => ValeurComparee::Affichee,
        ];
    }

    public function validee(): static
    {
        return $this->state(fn (): array => ['validee_le' => now(), 'validee_par_id' => User::factory()]);
    }
}
