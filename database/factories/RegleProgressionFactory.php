<?php

namespace Database\Factories;

use App\Models\RegleProgression;
use App\Models\TypeDecision;
use App\Models\VersionProgression;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RegleProgression> */
class RegleProgressionFactory extends Factory
{
    protected $model = RegleProgression::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'version_progression_id' => VersionProgression::factory(),
            'ordre' => 1,
            'type_decision_id' => TypeDecision::factory(),
        ];
    }
}
