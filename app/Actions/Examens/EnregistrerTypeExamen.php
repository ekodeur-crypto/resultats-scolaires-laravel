<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Enums\NatureExamen;
use App\Enums\RegleRattrapage;
use App\Models\TypeExamen;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Crée, modifie ou désactive un modèle d’examen. Les examens déjà créés gardent leurs valeurs (F-EXA-001). */
final class EnregistrerTypeExamen
{
    use EnregistreAvecAudit;

    /** @param  array{code: string, libelle: string, nature?: string, coefficient_defaut?: string, regle_rattrapage_defaut?: ?string, actif?: bool}  $donnees */
    public function executer(User $auteur, array $donnees, ?TypeExamen $type = null): TypeExamen
    {
        Autorisation::exigerPartout($auteur, 'examens.creer');
        $type ??= new TypeExamen;

        $valides = Validator::make($donnees, [
            'code' => ['required', 'string', 'max:10', 'alpha_num:ascii', new NonPris($type, 'code')],
            'libelle' => ['required', 'string', 'max:120', new NonPris($type, 'libelle')],
            'coefficient_defaut' => ['sometimes', 'required', 'string', 'regex:/^\d{1,3}([.,]\d{1,2})?$/D', 'not_regex:/^0+([.,]0+)?$/D'],
            'regle_rattrapage_defaut' => ['sometimes', 'nullable', Rule::enum(RegleRattrapage::class)],
            'nature' => ['sometimes', 'required', Rule::enum(NatureExamen::class)],
            'actif' => ['sometimes', 'boolean'],
        ], ['coefficient_defaut.not_regex' => 'Un coefficient est supérieur à zéro.'])->validate();

        $valides['code'] = strtoupper($valides['code']);

        if (isset($valides['coefficient_defaut'])) {
            $valides['coefficient_defaut'] = str_replace(',', '.', $valides['coefficient_defaut']);
        }

        $this->enregistrer($auteur, $type, $valides, 'examens.creer');

        return $type;
    }
}
