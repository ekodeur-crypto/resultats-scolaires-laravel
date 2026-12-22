<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Models\Matiere;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Crée ou modifie une matière du catalogue (F-CFG-002). Son enseignement dans une classe se règle par année (lot 2). */
final class EnregistrerMatiere
{
    use EnregistreAvecAudit;

    /** @param  array{code: string, libelle: string, libelle_court?: ?string}  $donnees */
    public function executer(User $auteur, array $donnees, ?Matiere $matiere = null): Matiere
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_matieres');
        $matiere ??= new Matiere;

        $valides = Validator::make($donnees, [
            'code' => ['required', 'string', 'max:30', new NonPris($matiere, 'code')],
            'libelle' => ['required', 'string', 'max:120', new NonPris($matiere, 'libelle')],
            'libelle_court' => ['nullable', 'string', 'max:50'],
        ])->validate();

        $this->enregistrer($auteur, $matiere, $valides, 'configuration.configurer_matieres');

        return $matiere;
    }
}
