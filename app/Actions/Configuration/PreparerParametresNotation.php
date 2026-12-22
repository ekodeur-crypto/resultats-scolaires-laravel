<?php

namespace App\Actions\Configuration;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Enums\ActionHorsBareme;
use App\Enums\RegleStatut;
use App\Models\ParametresNotation;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Prépare une nouvelle version des règles de notation : base commune, absences, dispenses, non évalué, hors barème
 * (F-CFG-003, RB-NOT-001, RB-NOT-003, RB-CAL-007). Elle ne sert qu'après ValiderParametres (RB-CFG-004).
 */
final class PreparerParametresNotation
{
    use EnregistreAvecAudit;

    /** @param  array<string, mixed>  $donnees */
    public function executer(User $auteur, array $donnees): ParametresNotation
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_calcul');
        $regle = ['required', Rule::enum(RegleStatut::class)];

        $valides = Validator::make($donnees, [
            'base_commune' => ['bail', 'required', 'string', 'regex:/^\d{1,3}([.,]\d{1,2})?$/D', 'not_regex:/^0+([.,]0+)?$/D'],
            'regle_absence_justifiee' => $regle,
            'regle_absence_injustifiee' => $regle,
            'regle_dispense' => $regle,
            'regle_non_evalue' => $regle,
            'note_hors_bareme' => ['required', Rule::enum(ActionHorsBareme::class)],
        ])->validate();

        $valides['base_commune'] = str_replace(',', '.', $valides['base_commune']);
        $parametres = new ParametresNotation(['version' => 1 + (int) ParametresNotation::query()->max('version')]);
        $this->enregistrer($auteur, $parametres, $valides, 'configuration.configurer_calcul');

        return $parametres;
    }
}
