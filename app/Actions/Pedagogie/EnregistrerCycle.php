<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Models\Cycle;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Crée ou modifie un cycle, qui regroupe des niveaux (F-CFG-002). */
final class EnregistrerCycle
{
    use EnregistreAvecAudit;

    /** @param  array{libelle: string, ordre: int}  $donnees */
    public function executer(User $auteur, array $donnees, ?Cycle $cycle = null): Cycle
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_niveaux');
        $cycle ??= new Cycle;

        $valides = Validator::make($donnees, [
            'libelle' => ['required', 'string', 'max:120', new NonPris($cycle, 'libelle')],
            'ordre' => ['required', 'integer', 'between:1,999', new NonPris($cycle, 'ordre')],
        ])->validate();

        $this->enregistrer($auteur, $cycle, $valides, 'configuration.configurer_niveaux');

        return $cycle;
    }
}
