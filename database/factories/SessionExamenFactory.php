<?php

namespace Database\Factories;

use App\Models\Examen;
use App\Models\SessionExamen;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SessionExamen> */
class SessionExamenFactory extends Factory
{
    protected $model = SessionExamen::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'examen_id' => Examen::factory(),
            'libelle' => 'Lundi matin',
            'date' => fn (array $a) => Examen::find($a['examen_id'])->date_debut,
        ];
    }
}
