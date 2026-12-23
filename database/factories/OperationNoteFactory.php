<?php

namespace Database\Factories;

use App\Enums\EtatSaisie;
use App\Models\EpreuveClasse;
use App\Models\OperationNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OperationNote> */
class OperationNoteFactory extends Factory
{
    protected $model = OperationNote::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'epreuve_classe_id' => EpreuveClasse::factory(),
            'user_id' => User::factory(),
            'operation' => 'notes.soumettre',
            'statut_avant' => EtatSaisie::EnSaisie,
            'statut_apres' => EtatSaisie::Soumise,
            'effectuee_le' => now(),
        ];
    }
}
