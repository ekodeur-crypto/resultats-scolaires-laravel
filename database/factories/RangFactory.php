<?php

namespace Database\Factories;

use App\Models\Classement;
use App\Models\Rang;
use App\Models\Resultat;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Rang> */
class RangFactory extends Factory
{
    protected $model = Rang::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'classement_id' => Classement::factory(),
            'resultat_id' => Resultat::factory(),
            'valeur' => '12.714',
            'rang' => 1,
        ];
    }
}
