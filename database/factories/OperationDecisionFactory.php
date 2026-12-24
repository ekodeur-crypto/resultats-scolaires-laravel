<?php

namespace Database\Factories;

use App\Enums\EtapeDecision;
use App\Models\Decision;
use App\Models\OperationDecision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OperationDecision> */
class OperationDecisionFactory extends Factory
{
    protected $model = OperationDecision::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'decision_id' => Decision::factory(),
            'type' => EtapeDecision::PropositionAutomatique,
            'auteur_id' => User::factory(),
            'date' => now(),
        ];
    }
}
