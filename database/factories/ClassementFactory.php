<?php

namespace Database\Factories;

use App\Enums\PerimetreClassement;
use App\Enums\PorteeCalcul;
use App\Models\ClasseAnnuelle;
use App\Models\Classement;
use App\Models\ParametresCalcul;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Classement> */
class ClassementFactory extends Factory
{
    protected $model = Classement::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'classe_annuelle_id' => ClasseAnnuelle::factory(),
            'annee_scolaire_id' => fn (array $a) => ClasseAnnuelle::find($a['classe_annuelle_id'])->annee_scolaire_id,
            'niveau_id' => fn (array $a) => ClasseAnnuelle::find($a['classe_annuelle_id'])->niveau_id,
            'portee' => PorteeCalcul::Annee,
            'perimetre' => PerimetreClassement::Classe,
            'version' => 1,
            'effectif' => 1,
            'parametres_calcul_id' => ParametresCalcul::factory(),
            'genere_par_id' => User::factory(),
            'genere_le' => now(),
        ];
    }
}
