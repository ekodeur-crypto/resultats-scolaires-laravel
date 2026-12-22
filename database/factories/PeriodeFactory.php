<?php

namespace Database\Factories;

use App\Enums\TypePeriode;
use App\Models\AnneeScolaire;
use App\Models\Periode;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Periode> */
class PeriodeFactory extends Factory
{
    protected $model = Periode::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'annee_scolaire_id' => AnneeScolaire::factory(),
            'type' => TypePeriode::Trimestre,
            'numero' => 1,
            'libelle' => 'Trimestre 1',
            'date_debut' => '2026-09-01',
            'date_fin' => '2026-12-18',
        ];
    }
}
