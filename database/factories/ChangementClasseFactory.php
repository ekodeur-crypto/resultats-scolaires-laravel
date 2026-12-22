<?php

namespace Database\Factories;

use App\Enums\ModeChangement;
use App\Enums\StatutChangement;
use App\Models\ChangementClasse;
use App\Models\ClasseAnnuelle;
use App\Models\Inscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ChangementClasse> */
class ChangementClasseFactory extends Factory
{
    protected $model = ChangementClasse::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'inscription_id' => Inscription::factory(),
            'ancienne_id' => ClasseAnnuelle::factory(),
            'nouvelle_id' => ClasseAnnuelle::factory(),
            'date_effet' => today(),
            'motif' => fake()->sentence(),
            'mode' => ModeChangement::SurDemande,
            'statut' => StatutChangement::Demande,
        ];
    }
}
