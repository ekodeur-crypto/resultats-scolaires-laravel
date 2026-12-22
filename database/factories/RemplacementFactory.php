<?php

namespace Database\Factories;

use App\Enums\NatureRemplacement;
use App\Models\Affectation;
use App\Models\Remplacement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Remplacement> */
class RemplacementFactory extends Factory
{
    protected $model = Remplacement::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'remplacee_id' => Affectation::factory(),
            'remplacante_id' => Affectation::factory(),
            'nature' => NatureRemplacement::Temporaire,
            'debut' => today(),
        ];
    }
}
