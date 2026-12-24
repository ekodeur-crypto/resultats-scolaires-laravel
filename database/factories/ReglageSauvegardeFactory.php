<?php

namespace Database\Factories;

use App\Models\ReglageSauvegarde;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReglageSauvegarde> */
class ReglageSauvegardeFactory extends Factory
{
    protected $model = ReglageSauvegarde::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre_gardees' => 30,
        ];
    }
}
