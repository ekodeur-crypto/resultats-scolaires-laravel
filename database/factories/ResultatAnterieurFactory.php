<?php

namespace Database\Factories;

use App\Enums\NatureResultat;
use App\Models\Inscription;
use App\Models\ResultatAnterieur;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ResultatAnterieur> */
class ResultatAnterieurFactory extends Factory
{
    protected $model = ResultatAnterieur::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'inscription_id' => Inscription::factory(),
            'etablissement_origine' => fake()->company(),
            'periode_origine' => 'Trimestre 1',
            'matiere_origine' => 'Mathématiques',
            'nature' => NatureResultat::Note,
            'valeur' => '35',
            'note_maximale' => '40',
        ];
    }
}
