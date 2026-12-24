<?php

namespace Database\Seeders;

use App\Enums\ActionHorsBareme;
use App\Enums\MethodeGenerale;
use App\Enums\MethodeMoyenne;
use App\Enums\ModePresentation;
use App\Enums\NumerotationRang;
use App\Enums\RegleStatut;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use Illuminate\Database\Seeder;

/** Règles retenues par l'école (décision 0012), préparées mais pas en vigueur : le proviseur les valide (RB-CFG-004). Des règles existantes ne sont pas touchées. */
class ReglesCalculSeeder extends Seeder
{
    public function run(): void
    {
        if (ParametresNotation::query()->doesntExist()) {
            ParametresNotation::query()->create([
                'version' => 1,
                'base_commune' => '20',
                'regle_absence_justifiee' => RegleStatut::ExclureDuCalcul,
                'regle_absence_injustifiee' => RegleStatut::CompterZero,
                'regle_dispense' => RegleStatut::ExclureDuCalcul,
                'regle_non_evalue' => RegleStatut::CompterZero,
                'note_hors_bareme' => ActionHorsBareme::Refuser,
            ]);
        }

        if (ParametresCalcul::query()->doesntExist()) {
            ParametresCalcul::query()->create([
                'version' => 1,
                'methode_moyenne_matiere' => MethodeMoyenne::Ponderee,
                'methode_moyenne_generale' => MethodeGenerale::ParMatiere,
                'mode_presentation' => ModePresentation::Arrondi,
                'nombre_decimales' => 3,
                'numerotation_ex_aequo' => NumerotationRang::Standard,
            ]);
        }
    }
}
