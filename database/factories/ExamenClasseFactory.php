<?php

namespace Database\Factories;

use App\Models\ClasseAnnuelle;
use App\Models\Examen;
use App\Models\ExamenClasse;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExamenClasse> */
class ExamenClasseFactory extends Factory
{
    protected $model = ExamenClasse::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'examen_id' => Examen::factory(),
            'annee_scolaire_id' => fn (array $a) => Examen::find($a['examen_id'])->annee_scolaire_id,
            'classe_annuelle_id' => fn (array $a) => ClasseAnnuelle::factory()->create(['annee_scolaire_id' => $a['annee_scolaire_id']])->id,
        ];
    }
}
