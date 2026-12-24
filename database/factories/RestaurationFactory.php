<?php

namespace Database\Factories;

use App\Enums\ResultatOperation;
use App\Models\Restauration;
use App\Models\Sauvegarde;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Restauration> */
class RestaurationFactory extends Factory
{
    protected $model = Restauration::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'sauvegarde_id' => Sauvegarde::factory(),
            'date' => now(),
            'motif' => 'Erreur de saisie',
            'resultat' => ResultatOperation::Reussi,
        ];
    }
}
