<?php

namespace Database\Factories;

use App\Models\ProfilAdministratif;
use Illuminate\Database\Eloquent\Factories\Factory;
use Spatie\Permission\Models\Role;

/** @extends Factory<ProfilAdministratif> */
class ProfilAdministratifFactory extends Factory
{
    protected $model = ProfilAdministratif::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'role_id' => fn (array $a) => Role::findOrCreate(fake()->unique()->slug(3))->getKey(),
            'nom' => fake()->unique()->jobTitle(),
        ];
    }
}
