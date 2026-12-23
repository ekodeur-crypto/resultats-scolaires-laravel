<?php

namespace Database\Factories;

use App\Models\CorrectionNote;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CorrectionNote> */
class CorrectionNoteFactory extends Factory
{
    protected $model = CorrectionNote::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'note_id' => Note::factory(),
            'ancienne_valeur' => '12.00',
            'nouvelle_valeur' => '12.50',
            'ancien_auteur_id' => User::factory(),
            'motif' => 'Erreur de report',
            'auteur_id' => User::factory(),
            'effectuee_le' => now(),
        ];
    }
}
