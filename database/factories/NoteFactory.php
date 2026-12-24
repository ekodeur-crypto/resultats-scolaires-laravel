<?php

namespace Database\Factories;

use App\Enums\StatutNote;
use App\Models\Note;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Note> */
class NoteFactory extends Factory
{
    protected $model = Note::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'participation_epreuve_id' => ParticipationEpreuve::factory()->state(['statut' => StatutNote::Present]),
            'valeur' => '12.50',
            'auteur_id' => User::factory(),
            'saisie_le' => now(),
        ];
    }
}
