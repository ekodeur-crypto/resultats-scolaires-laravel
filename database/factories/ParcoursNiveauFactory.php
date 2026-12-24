<?php

namespace Database\Factories;

use App\Models\Niveau;
use App\Models\ParcoursNiveau;
use App\Models\VersionProgression;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ParcoursNiveau> */
class ParcoursNiveauFactory extends Factory
{
    protected $model = ParcoursNiveau::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'version_progression_id' => VersionProgression::factory(),
            'niveau_id' => Niveau::factory(),
            'niveau_suivant_id' => Niveau::factory(),
        ];
    }
}
