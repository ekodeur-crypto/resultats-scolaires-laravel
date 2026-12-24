<?php

namespace Database\Factories;

use App\Enums\OrigineParticipation;
use App\Enums\StatutParticipation;
use App\Models\ExamenClasse;
use App\Models\Inscription;
use App\Models\Participation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Participation> */
class ParticipationFactory extends Factory
{
    protected $model = Participation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'examen_id' => fn () => ExamenClasse::factory()->create()->examen_id,
            'classe_annuelle_id' => fn (array $a) => (ExamenClasse::where('examen_id', $a['examen_id'])->first()
                ?? ExamenClasse::factory()->create(['examen_id' => $a['examen_id']]))->classe_annuelle_id,
            'inscription_id' => fn (array $a) => Inscription::factory()->validee()->create(['classe_annuelle_id' => $a['classe_annuelle_id']])->id,
            'annee_scolaire_id' => fn (array $a) => Inscription::find($a['inscription_id'])->annee_scolaire_id,
            'origine' => OrigineParticipation::Automatique,
            'statut' => StatutParticipation::Active,
        ];
    }
}
