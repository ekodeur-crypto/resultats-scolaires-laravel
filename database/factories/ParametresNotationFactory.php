<?php

namespace Database\Factories;

use App\Enums\ActionHorsBareme;
use App\Enums\RegleStatut;
use App\Models\ParametresNotation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ParametresNotation> */
class ParametresNotationFactory extends Factory
{
    protected $model = ParametresNotation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'version' => fake()->unique()->numberBetween(1, 100000),
            'base_commune' => '20',
            'regle_absence_justifiee' => RegleStatut::ExclureDuCalcul,
            'regle_absence_injustifiee' => RegleStatut::Bloquer,
            'regle_dispense' => RegleStatut::ExclureDuCalcul,
            'regle_non_evalue' => RegleStatut::Bloquer,
            'note_hors_bareme' => ActionHorsBareme::Refuser,
        ];
    }

    public function validee(): static
    {
        return $this->state(fn (): array => ['validee_le' => now(), 'validee_par_id' => User::factory()]);
    }
}
