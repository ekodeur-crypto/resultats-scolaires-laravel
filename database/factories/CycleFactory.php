<?php

namespace Database\Factories;

use App\Models\Cycle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cycle> */
class CycleFactory extends Factory
{
    protected $model = Cycle::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'libelle' => fake()->unique()->bothify('Cycle ##??'),
            'ordre' => 1,
        ];
    }
}
