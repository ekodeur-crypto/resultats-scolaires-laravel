<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Enums\NatureSerie;
use App\Models\Serie;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Crée ou modifie une série ou une filière (F-CFG-002). */
final class EnregistrerSerie
{
    use EnregistreAvecAudit;

    /** @param  array{code: string, libelle: string, nature: string|NatureSerie}  $donnees */
    public function executer(User $auteur, array $donnees, ?Serie $serie = null): Serie
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_series');
        $serie ??= new Serie;

        $valides = Validator::make($donnees, [
            'code' => ['required', 'string', 'max:30', new NonPris($serie, 'code')],
            'libelle' => ['required', 'string', 'max:120'],
            'nature' => ['required', Rule::enum(NatureSerie::class)],
        ])->validate();

        $this->enregistrer($auteur, $serie, $valides, 'configuration.configurer_series');

        return $serie;
    }
}
