<?php

namespace Database\Factories;

use App\Enums\PorteeCalcul;
use App\Enums\StatutCalcul;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\ParametresCalcul;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Calcul> */
class CalculFactory extends Factory
{
    protected $model = Calcul::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'classe_annuelle_id' => ClasseAnnuelle::factory(),
            'annee_scolaire_id' => fn (array $a) => ClasseAnnuelle::find($a['classe_annuelle_id'])->annee_scolaire_id,
            'portee' => PorteeCalcul::Periode,
            'periode_id' => fn (array $a) => Periode::factory()->create(['annee_scolaire_id' => $a['annee_scolaire_id']])->id,
            'version' => 1,
            'statut' => StatutCalcul::Provisoire,
            'parametres_calcul_id' => ParametresCalcul::factory(),
            'base_commune' => '20',
            'empreinte' => str_repeat('0', 64),
            'calcule_par_id' => User::factory(),
            'calcule_le' => now(),
        ];
    }
}
