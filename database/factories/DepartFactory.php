<?php

namespace Database\Factories;

use App\Models\Depart;
use App\Models\Inscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Depart> */
class DepartFactory extends Factory
{
    protected $model = Depart::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'inscription_id' => Inscription::factory(),
            'date' => today(),
            'motif' => fake()->sentence(),
        ];
    }
}
