<?php

namespace Database\Factories;

use App\Enums\StatutReprise;
use App\Models\AnneeScolaire;
use App\Models\RepriseConfiguration;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RepriseConfiguration> */
class RepriseConfigurationFactory extends Factory
{
    protected $model = RepriseConfiguration::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'source_id' => AnneeScolaire::factory(),
            'cible_id' => AnneeScolaire::factory(),
            'elements' => ['classes'],
            'statut' => StatutReprise::Preparee,
        ];
    }
}
