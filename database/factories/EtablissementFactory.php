<?php

namespace Database\Factories;

use App\Models\Etablissement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Etablissement> */
class EtablissementFactory extends Factory
{
    protected $model = Etablissement::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nom' => fake()->company(),
        ];
    }
}
