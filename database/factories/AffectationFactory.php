<?php

namespace Database\Factories;

use App\Enums\StatutAffectation;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Enseignant;
use App\Models\Matiere;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Affectation> */
class AffectationFactory extends Factory
{
    protected $model = Affectation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enseignant_id' => Enseignant::factory(),
            'classe_annuelle_id' => ClasseAnnuelle::factory(),
            'annee_scolaire_id' => fn (array $a) => ClasseAnnuelle::find($a['classe_annuelle_id'])?->annee_scolaire_id ?? AnneeScolaire::factory(),
            'matiere_id' => Matiere::factory(),
            'debut' => today(),
            'statut' => StatutAffectation::Active,
        ];
    }
}
