<?php

namespace Database\Factories;

use App\Models\Appreciation;
use App\Models\Inscription;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Appreciation> */
class AppreciationFactory extends Factory
{
    protected $model = Appreciation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'inscription_id' => Inscription::factory()->validee(),
            'annee_scolaire_id' => fn (array $a) => Inscription::find($a['inscription_id'])->annee_scolaire_id,
            'periode_id' => fn (array $a) => Periode::factory()->create(['annee_scolaire_id' => $a['annee_scolaire_id']])->id,
            'texte' => 'Bon trimestre.',
            'auteur_id' => User::factory(),
        ];
    }
}
