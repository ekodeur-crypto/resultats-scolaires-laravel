<?php

namespace Database\Factories;

use App\Models\Classe;
use App\Models\Niveau;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Classe> */
class ClasseFactory extends Factory
{
    protected $model = Classe::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'niveau_id' => Niveau::factory(),
            'code' => fake()->unique()->bothify('C##??'),
            'nom' => '6e A',
        ];
    }
}
