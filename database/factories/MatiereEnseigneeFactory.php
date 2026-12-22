<?php

namespace Database\Factories;

use App\Models\AnneeScolaire;
use App\Models\Matiere;
use App\Models\MatiereEnseignee;
use App\Models\Niveau;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MatiereEnseignee> */
class MatiereEnseigneeFactory extends Factory
{
    protected $model = MatiereEnseignee::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'annee_scolaire_id' => AnneeScolaire::factory(),
            'matiere_id' => Matiere::factory(),
            'niveau_id' => Niveau::factory(),
        ];
    }
}
