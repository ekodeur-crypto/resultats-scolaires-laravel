<?php

namespace Database\Factories;

use App\Models\Inscription;
use App\Models\Periode;
use App\Models\SuiviScolaire;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SuiviScolaire> */
class SuiviScolaireFactory extends Factory
{
    protected $model = SuiviScolaire::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'inscription_id' => Inscription::factory()->validee(),
            'annee_scolaire_id' => fn (array $a) => Inscription::find($a['inscription_id'])->annee_scolaire_id,
            'periode_id' => fn (array $a) => Periode::factory()->create(['annee_scolaire_id' => $a['annee_scolaire_id']])->id,
            'valeurs' => ['retards' => '2'],
            'distinctions' => [],
            'auteur_id' => User::factory(),
        ];
    }
}
