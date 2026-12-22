<?php

namespace Database\Factories;

use App\Models\TypeExamen;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TypeExamen> */
class TypeExamenFactory extends Factory
{
    protected $model = TypeExamen::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('??????'),
            'libelle' => fake()->unique()->bothify('Type ????-####'),
            'coefficient_defaut' => '1',
        ];
    }
}
