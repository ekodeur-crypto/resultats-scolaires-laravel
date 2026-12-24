<?php

namespace Database\Factories;

use App\Enums\EtatSauvegarde;
use App\Enums\OrigineSauvegarde;
use App\Models\Sauvegarde;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sauvegarde> */
class SauvegardeFactory extends Factory
{
    protected $model = Sauvegarde::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'date' => now(),
            'origine' => OrigineSauvegarde::Manuelle,
            'fichier' => fake()->unique()->uuid().'.sauvegarde',
            'taille' => 1000,
            'empreinte' => str_repeat('a', 64),
            'etat' => EtatSauvegarde::Reussie,
            'controlee_le' => now(),
        ];
    }
}
