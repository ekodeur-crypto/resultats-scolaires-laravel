<?php

namespace Database\Factories;

use App\Models\Cycle;
use App\Models\Niveau;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Niveau> */
class NiveauFactory extends Factory
{
    protected $model = Niveau::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'cycle_id' => Cycle::factory(),
            'code' => fake()->unique()->bothify('N##??'),
            'libelle' => 'Sixième',
            'ordre' => 1,
        ];
    }
}
