<?php

namespace Database\Factories;

use App\Models\ReglageStatistiques;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReglageStatistiques> */
class ReglageStatistiquesFactory extends Factory
{
    protected $model = ReglageStatistiques::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'version' => fake()->unique()->numberBetween(1, 100000),
            'tranches' => ['0', '5', '10', '15', '20'],
        ];
    }
}
