<?php

namespace Database\Factories;

use App\Enums\StatutExamen;
use App\Models\Examen;
use App\Models\OperationExamen;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OperationExamen> */
class OperationExamenFactory extends Factory
{
    protected $model = OperationExamen::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'examen_id' => Examen::factory(),
            'user_id' => User::factory(),
            'operation' => 'examens.creer',
            'statut_apres' => StatutExamen::Brouillon,
            'effectuee_le' => now(),
        ];
    }
}
