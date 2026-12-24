<?php

namespace Database\Factories;

use App\Models\Epreuve;
use App\Models\EpreuveClasse;
use App\Models\ExamenMatiere;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EpreuveClasse> */
class EpreuveClasseFactory extends Factory
{
    protected $model = EpreuveClasse::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'epreuve_id' => Epreuve::factory(),
            'examen_id' => fn (array $a) => Epreuve::find($a['epreuve_id'])->examen_id,
            'matiere_id' => fn (array $a) => Epreuve::find($a['epreuve_id'])->matiere_id,
            'classe_annuelle_id' => fn (array $a) => ExamenMatiere::factory()
                ->create(['examen_id' => $a['examen_id'], 'matiere_id' => $a['matiere_id']])->classe_annuelle_id,
        ];
    }
}
