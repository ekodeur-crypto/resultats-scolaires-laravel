<?php

namespace Database\Factories;

use App\Enums\StatutDecision;
use App\Models\Decision;
use App\Models\Deliberation;
use App\Models\Resultat;
use App\Models\TypeDecision;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Decision> */
class DecisionFactory extends Factory
{
    protected $model = Decision::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'deliberation_id' => Deliberation::factory(),
            'resultat_id' => fn (array $a) => Resultat::factory()->create(['calcul_id' => Deliberation::find($a['deliberation_id'])->calcul_id])->id,
            'inscription_id' => fn (array $a) => Resultat::find($a['resultat_id'])->inscription_id,
            'proposition_id' => TypeDecision::factory(),
            'statut' => StatutDecision::Proposee,
        ];
    }
}
