<?php

namespace Database\Factories;

use App\Enums\StatutClasse;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\ClasseAnnuelle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClasseAnnuelle> */
class ClasseAnnuelleFactory extends Factory
{
    protected $model = ClasseAnnuelle::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'classe_id' => Classe::factory(),
            'annee_scolaire_id' => AnneeScolaire::factory(),
            'niveau_id' => fn (array $a) => Classe::find($a['classe_id'])->niveau_id,
            'serie_id' => fn (array $a) => Classe::find($a['classe_id'])->serie_id,
            'libelle' => '6e A',
            'statut' => StatutClasse::Ouverte,
        ];
    }
}
