<?php

namespace Database\Factories;

use App\Enums\EvenementConnexion;
use App\Models\JournalConnexion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JournalConnexion> */
class JournalConnexionFactory extends Factory
{
    protected $model = JournalConnexion::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => now(),
            'identifiant_saisi' => fake()->userName(),
            'evenement' => EvenementConnexion::ConnexionReussie,
        ];
    }
}
