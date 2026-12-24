<?php

namespace Database\Factories;

use App\Models\DemandeCorrection;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DemandeCorrection> */
class DemandeCorrectionFactory extends Factory
{
    protected $model = DemandeCorrection::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'participation_epreuve_id' => ParticipationEpreuve::factory(),
            'valeur_proposee' => '12.00',
            'motif' => 'Total faux',
            'demandeur_id' => User::factory(),
            'demandee_le' => now(),
        ];
    }
}
