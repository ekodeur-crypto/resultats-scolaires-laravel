<?php

namespace Database\Factories;

use App\Enums\TypeOperationPublication;
use App\Models\OperationPublication;
use App\Models\PublicationClasse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OperationPublication> */
class OperationPublicationFactory extends Factory
{
    protected $model = OperationPublication::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'publication_classe_id' => PublicationClasse::factory(),
            'type' => TypeOperationPublication::Publiee,
            'auteur_id' => User::factory(),
            'date' => now(),
        ];
    }
}
