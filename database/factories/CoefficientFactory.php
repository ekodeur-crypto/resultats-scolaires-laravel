<?php

namespace Database\Factories;

use App\Models\Coefficient;
use App\Models\MatiereEnseignee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Coefficient> */
class CoefficientFactory extends Factory
{
    protected $model = Coefficient::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'matiere_enseignee_id' => MatiereEnseignee::factory(),
            'valeur' => '2',
            'applicable_du' => '2026-09-01',
        ];
    }
}
