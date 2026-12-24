<?php

namespace Database\Factories;

use App\Enums\EtatResultat;
use App\Models\Calcul;
use App\Models\Inscription;
use App\Models\Resultat;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Resultat> */
class ResultatFactory extends Factory
{
    protected $model = Resultat::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'calcul_id' => Calcul::factory(),
            'inscription_id' => fn (array $a) => Inscription::factory()->validee()->create(['classe_annuelle_id' => Calcul::find($a['calcul_id'])->classe_annuelle_id])->id,
            'etat' => EtatResultat::Complet,
            'moyenne_exacte' => '89/7',
            'moyenne_officielle' => '12.714',
        ];
    }
}
