<?php

namespace Database\Factories;

use App\Models\Matiere;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Matiere> */
class MatiereFactory extends Factory
{
    protected $model = Matiere::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('M##??'),
            'libelle' => 'Mathématiques',
        ];
    }
}
