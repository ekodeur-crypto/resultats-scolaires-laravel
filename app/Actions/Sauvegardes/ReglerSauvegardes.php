<?php

namespace App\Actions\Sauvegardes;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Enums\OperationCritique;
use App\Models\ReglageSauvegarde;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Règle l'heure, le nombre gardé et les opérations sauvegardées avant (F-SAU-001 à 003, RB-SAU-001). */
final class ReglerSauvegardes
{
    use EnregistreAvecAudit;

    /** @param  array<string, mixed>  $donnees  actives, heure (HH:MM), nombre_gardees, operations */
    public function executer(User $auteur, array $donnees): ReglageSauvegarde
    {
        Autorisation::exigerPartout($auteur, 'configuration.modifier_parametres');
        $valides = Validator::make($donnees, [
            'actives' => ['required', 'boolean'],
            'heure' => ['required', 'date_format:H:i'],
            'nombre_gardees' => ['required', 'integer', 'between:2,365'],
            'operations' => ['present', 'array', 'list'],
            'operations.*' => ['distinct', Rule::enum(OperationCritique::class)],
        ])->validate();
        $reglage = ReglageSauvegarde::actuel();
        $this->enregistrer($auteur, $reglage, $valides, 'configuration.modifier_parametres');

        return $reglage;
    }
}
