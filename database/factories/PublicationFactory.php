<?php

namespace Database\Factories;

use App\Enums\PorteeCalcul;
use App\Models\Periode;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Publication> */
class PublicationFactory extends Factory
{
    protected $model = Publication::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'periode_id' => Periode::factory(),
            'annee_scolaire_id' => fn (array $a) => Periode::find($a['periode_id'])->annee_scolaire_id,
            'portee' => PorteeCalcul::Periode,
            'publiee_par_id' => User::factory(),
            'publiee_le' => now(),
        ];
    }
}
