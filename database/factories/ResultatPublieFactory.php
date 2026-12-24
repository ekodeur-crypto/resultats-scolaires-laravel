<?php

namespace Database\Factories;

use App\Models\PublicationClasse;
use App\Models\Resultat;
use App\Models\ResultatPublie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ResultatPublie> */
class ResultatPublieFactory extends Factory
{
    protected $model = ResultatPublie::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'resultat_id' => Resultat::factory(),
            'inscription_id' => fn (array $a) => Resultat::find($a['resultat_id'])->inscription_id,
            'publication_classe_id' => fn (array $a) => PublicationClasse::factory()->create(['calcul_id' => Resultat::find($a['resultat_id'])->calcul_id])->id,
            'contenu' => [],
        ];
    }
}
