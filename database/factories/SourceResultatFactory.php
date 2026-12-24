<?php

namespace Database\Factories;

use App\Models\Resultat;
use App\Models\SourceResultat;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SourceResultat> */
class SourceResultatFactory extends Factory
{
    protected $model = SourceResultat::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'resultat_id' => Resultat::factory(),
            'source_id' => Resultat::factory(),
            'poids' => '1',
        ];
    }
}
