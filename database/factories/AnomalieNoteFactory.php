<?php

namespace Database\Factories;

use App\Models\AnomalieNote;
use App\Models\EpreuveClasse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AnomalieNote> */
class AnomalieNoteFactory extends Factory
{
    protected $model = AnomalieNote::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'epreuve_classe_id' => EpreuveClasse::factory(),
            'description' => 'Deux copies semblent inversées.',
            'signalee_par_id' => User::factory(),
        ];
    }
}
