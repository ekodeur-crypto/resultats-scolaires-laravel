<?php

namespace Database\Seeders;

use App\Enums\NatureExamen;
use App\Models\TypeExamen;
use Illuminate\Database\Seeder;

/** Modèles d'examens de F-EXA-001, de même poids (décision 0010). L'école les ajuste ensuite : un type existant n'est pas touché. */
class TypesExamensSeeder extends Seeder
{
    private const TYPES = [
        'DEV' => 'Devoir',
        'COMPO' => 'Composition',
        'TRIM' => 'Examen trimestriel',
        'SEM' => 'Examen semestriel',
        'BLANC' => 'Examen blanc',
        'FINAL' => 'Examen final',
    ];

    public function run(): void
    {
        foreach (self::TYPES as $code => $libelle) {
            TypeExamen::query()->firstOrCreate(['code' => $code], ['libelle' => $libelle, 'coefficient_defaut' => '1', 'nature' => $code === 'DEV' ? NatureExamen::Classe : NatureExamen::Composition]);
        }
    }
}
