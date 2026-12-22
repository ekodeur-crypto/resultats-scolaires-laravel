<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Models\Niveau;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Crée ou modifie un niveau (F-CFG-002). L'ordre est unique : il désigne le niveau suivant à la promotion. */
final class EnregistrerNiveau
{
    use EnregistreAvecAudit;

    /** @param  array{cycle_id: int, code: string, libelle: string, ordre: int}  $donnees */
    public function executer(User $auteur, array $donnees, ?Niveau $niveau = null): Niveau
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_niveaux');
        $niveau ??= new Niveau;

        $valides = Validator::make($donnees, [
            'cycle_id' => ['required', 'integer', 'exists:cycles,id'],
            'code' => ['required', 'string', 'max:30', new NonPris($niveau, 'code')],
            'libelle' => ['required', 'string', 'max:120'],
            'ordre' => ['required', 'integer', 'between:1,999', new NonPris($niveau, 'ordre')],
        ])->validate();

        $this->enregistrer($auteur, $niveau, $valides, 'configuration.configurer_niveaux');

        return $niveau;
    }
}
