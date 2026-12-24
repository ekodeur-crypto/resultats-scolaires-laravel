<?php

namespace Database\Factories;

use App\Models\EpreuveClasse;
use App\Models\Participation;
use App\Models\ParticipationEpreuve;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ParticipationEpreuve> */
class ParticipationEpreuveFactory extends Factory
{
    protected $model = ParticipationEpreuve::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'epreuve_classe_id' => EpreuveClasse::factory(),
            'examen_id' => fn (array $a) => EpreuveClasse::find($a['epreuve_classe_id'])->examen_id,
            'classe_annuelle_id' => fn (array $a) => EpreuveClasse::find($a['epreuve_classe_id'])->classe_annuelle_id,
            'participation_id' => fn (array $a) => Participation::factory()
                ->create(['examen_id' => $a['examen_id'], 'classe_annuelle_id' => $a['classe_annuelle_id']])->id,
        ];
    }
}
