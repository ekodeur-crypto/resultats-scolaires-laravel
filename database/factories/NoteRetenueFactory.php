<?php

namespace Database\Factories;

use App\Enums\StatutNote;
use App\Models\Epreuve;
use App\Models\NoteRetenue;
use App\Models\ResultatMatiere;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NoteRetenue> */
class NoteRetenueFactory extends Factory
{
    protected $model = NoteRetenue::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'resultat_matiere_id' => ResultatMatiere::factory(),
            'epreuve_id' => Epreuve::factory(),
            'statut' => StatutNote::Present,
            'valeur' => '14',
            'note_maximale' => '20',
            'poids' => '1',
            'coefficient_examen' => '1',
            'retenue' => true,
            'note_convertie' => '14',
        ];
    }
}
