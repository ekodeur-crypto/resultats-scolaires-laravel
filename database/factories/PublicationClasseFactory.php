<?php

namespace Database\Factories;

use App\Models\Calcul;
use App\Models\Publication;
use App\Models\PublicationClasse;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PublicationClasse> */
class PublicationClasseFactory extends Factory
{
    protected $model = PublicationClasse::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'calcul_id' => Calcul::factory(),
            'classe_annuelle_id' => fn (array $a) => Calcul::find($a['calcul_id'])->classe_annuelle_id,
            'publication_id' => fn (array $a) => Publication::factory()->create(['periode_id' => Calcul::find($a['calcul_id'])->periode_id])->id,
        ];
    }
}
