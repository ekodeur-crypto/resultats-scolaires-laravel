<?php

namespace Database\Factories;

use App\Enums\ActionHorsBareme;
use App\Enums\RegleStatut;
use App\Enums\StatutExamen;
use App\Models\Examen;
use App\Models\ParametresNotation;
use App\Models\Periode;
use App\Models\TypeExamen;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Examen> */
class ExamenFactory extends Factory
{
    protected $model = Examen::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'periode_id' => Periode::factory(),
            'annee_scolaire_id' => fn (array $a) => Periode::find($a['periode_id'])->annee_scolaire_id,
            'type_examen_id' => TypeExamen::factory(),
            'code' => fake()->unique()->bothify('EX-####??'),
            'intitule' => 'Composition',
            'date_debut' => fn (array $a) => Periode::find($a['periode_id'])->date_debut,
            'date_fin' => fn (array $a) => Periode::find($a['periode_id'])->date_fin,
            'statut' => StatutExamen::Brouillon,
            'coefficient' => '1',
            'base_commune' => '20',
            'regle_absence_justifiee' => RegleStatut::ExclureDuCalcul,
            'regle_absence_injustifiee' => RegleStatut::Bloquer,
            'regle_dispense' => RegleStatut::ExclureDuCalcul,
            'regle_non_evalue' => RegleStatut::Bloquer,
            'note_hors_bareme' => ActionHorsBareme::Refuser,
            'parametres_notation_id' => ParametresNotation::factory(),
        ];
    }
}
