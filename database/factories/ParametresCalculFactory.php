<?php

namespace Database\Factories;

use App\Enums\MethodeGenerale;
use App\Enums\MethodeMoyenne;
use App\Enums\ModePresentation;
use App\Enums\NumerotationRang;
use App\Models\ParametresCalcul;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ParametresCalcul> */
class ParametresCalculFactory extends Factory
{
    protected $model = ParametresCalcul::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'version' => fake()->unique()->numberBetween(1, 100000),
            'methode_moyenne_matiere' => MethodeMoyenne::Ponderee,
            'methode_moyenne_generale' => MethodeGenerale::ParMatiere,
            'mode_presentation' => ModePresentation::Arrondi,
            'nombre_decimales' => 2,
            'numerotation_ex_aequo' => NumerotationRang::Standard,
        ];
    }

    public function validee(): static
    {
        return $this->state(fn (): array => ['validee_le' => now(), 'validee_par_id' => User::factory()]);
    }
}
