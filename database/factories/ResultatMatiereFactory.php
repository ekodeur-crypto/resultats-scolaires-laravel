<?php

namespace Database\Factories;

use App\Enums\EtatResultat;
use App\Models\Matiere;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ResultatMatiere> */
class ResultatMatiereFactory extends Factory
{
    protected $model = ResultatMatiere::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'resultat_id' => Resultat::factory(),
            'matiere_id' => Matiere::factory(),
            'coefficient' => '4',
            'etat' => EtatResultat::Complet,
            'moyenne_exacte' => '14',
            'moyenne_officielle' => '14',
        ];
    }
}
