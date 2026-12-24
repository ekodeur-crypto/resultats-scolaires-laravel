<?php

namespace Database\Factories;

use App\Enums\Comparaison;
use App\Enums\MesureProgression;
use App\Models\ConditionProgression;
use App\Models\RegleProgression;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ConditionProgression> */
class ConditionProgressionFactory extends Factory
{
    protected $model = ConditionProgression::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'regle_progression_id' => RegleProgression::factory(),
            'mesure' => MesureProgression::MoyenneAnnee,
            'comparaison' => Comparaison::AuMoins,
            'valeur' => '10',
        ];
    }
}
