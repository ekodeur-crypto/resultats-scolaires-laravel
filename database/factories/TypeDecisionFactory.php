<?php

namespace Database\Factories;

use App\Enums\EffetDecision;
use App\Models\TypeDecision;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TypeDecision> */
class TypeDecisionFactory extends Factory
{
    protected $model = TypeDecision::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'libelle' => fake()->unique()->bothify('Décision ##??'),
            'effet' => EffetDecision::NiveauSuivant,
        ];
    }
}
