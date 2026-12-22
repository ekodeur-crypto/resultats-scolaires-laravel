<?php

namespace Database\Factories;

use App\Enums\NatureEpreuve;
use App\Models\Bareme;
use App\Models\Epreuve;
use App\Models\Examen;
use App\Models\Matiere;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Epreuve> */
class EpreuveFactory extends Factory
{
    protected $model = Epreuve::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'examen_id' => Examen::factory(),
            'matiere_id' => Matiere::factory(),
            'libelle' => 'Écrit',
            'nature' => NatureEpreuve::Ecrit,
            'date' => fn (array $a) => Examen::find($a['examen_id'])->date_debut,
            'bareme_id' => Bareme::factory(),
            'note_minimale' => '0',
            'note_maximale' => '20',
            'poids' => '1',
        ];
    }
}
