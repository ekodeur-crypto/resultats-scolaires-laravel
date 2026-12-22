<?php

namespace Database\Factories;

use App\Enums\Sens;
use App\Models\CritereDepartage;
use App\Models\ParametresCalcul;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CritereDepartage> */
class CritereDepartageFactory extends Factory
{
    protected $model = CritereDepartage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'parametres_calcul_id' => ParametresCalcul::factory(),
            'ordre' => 1,
            'critere' => 'moyenne_generale',
            'sens' => Sens::Decroissant,
        ];
    }
}
