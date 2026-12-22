<?php

namespace Database\Factories;

use App\Models\ExamenClasse;
use App\Models\ExamenMatiere;
use App\Models\Matiere;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExamenMatiere> */
class ExamenMatiereFactory extends Factory
{
    protected $model = ExamenMatiere::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'examen_id' => fn () => ExamenClasse::factory()->create()->examen_id,
            'classe_annuelle_id' => fn (array $a) => (ExamenClasse::where('examen_id', $a['examen_id'])->first()
                ?? ExamenClasse::factory()->create(['examen_id' => $a['examen_id']]))->classe_annuelle_id,
            'matiere_id' => Matiere::factory(),
            'coefficient' => '2',
        ];
    }
}
