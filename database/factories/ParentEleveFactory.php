<?php

namespace Database\Factories;

use App\Models\ParentEleve;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ParentEleve> */
class ParentEleveFactory extends Factory
{
    protected $model = ParentEleve::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nom' => fake()->lastName(),
            'prenoms' => fake()->firstName(),
        ];
    }
}
