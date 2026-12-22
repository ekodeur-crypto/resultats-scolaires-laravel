<?php

namespace Database\Factories;

use App\Models\Delegation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Delegation> */
class DelegationFactory extends Factory
{
    protected $model = Delegation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'delegant_id' => User::factory(),
            'delegataire_id' => User::factory(),
            'motif' => fake()->sentence(),
            'debut' => now()->subDay(),
            'fin' => now()->addMonth(),
        ];
    }
}
