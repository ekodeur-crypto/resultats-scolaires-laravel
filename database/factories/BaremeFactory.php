<?php

namespace Database\Factories;

use App\Models\Bareme;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Bareme> */
class BaremeFactory extends Factory
{
    protected $model = Bareme::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'libelle' => fake()->unique()->bothify('Barème ##??'),
            'note_minimale' => '0',
            'note_maximale' => '20',
        ];
    }
}
