<?php

namespace Database\Factories;

use App\Enums\StatutAnnee;
use App\Models\AnneeScolaire;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AnneeScolaire> */
class AnneeScolaireFactory extends Factory
{
    protected $model = AnneeScolaire::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'intitule' => fn (): string => ($debut = fake()->unique()->numberBetween(2100, 2900)).'-'.($debut + 1),
            'date_debut' => fn (array $a): string => substr($a['intitule'], 0, 4).'-09-01',
            'date_fin' => fn (array $a): string => substr($a['intitule'], 5, 4).'-07-15',
            'statut' => StatutAnnee::EnPreparation,
        ];
    }

    public function courante(): static
    {
        return $this->state(fn (): array => ['statut' => StatutAnnee::Active, 'est_courante' => true]);
    }
}
