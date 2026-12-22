<?php

namespace Database\Factories;

use App\Enums\NatureSerie;
use App\Models\Serie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Serie> */
class SerieFactory extends Factory
{
    protected $model = Serie::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('S##??'),
            'libelle' => 'Série scientifique',
            'nature' => NatureSerie::Serie,
        ];
    }
}
