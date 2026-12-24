<?php

namespace Database\Factories;

use App\Enums\PorteeCalcul;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Deliberation;
use App\Models\User;
use App\Models\VersionProgression;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Deliberation> */
class DeliberationFactory extends Factory
{
    protected $model = Deliberation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'classe_annuelle_id' => ClasseAnnuelle::factory(),
            'calcul_id' => fn (array $a) => Calcul::factory()->create(['classe_annuelle_id' => $a['classe_annuelle_id'], 'portee' => PorteeCalcul::Annee, 'periode_id' => null])->id,
            'version_progression_id' => VersionProgression::factory(),
            'preparee_par_id' => User::factory(),
            'preparee_le' => now(),
        ];
    }
}
