<?php

namespace Database\Factories;

use App\Enums\TypePerimetre;
use App\Models\Delegation;
use App\Models\Perimetre;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Perimetre> */
class PerimetreFactory extends Factory
{
    protected $model = Perimetre::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'delegation_id' => Delegation::factory(),
            'user_id' => fn (array $a) => Delegation::find($a['delegation_id'])?->delegataire_id ?? User::factory(),
            'type' => TypePerimetre::Etablissement,
            'debut' => today(),
        ];
    }
}
