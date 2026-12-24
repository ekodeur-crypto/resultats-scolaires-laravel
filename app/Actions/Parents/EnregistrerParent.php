<?php

namespace App\Actions\Parents;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\SaisitPersonne;
use App\Models\ParentEleve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Crée ou modifie le dossier d'un parent ou tuteur (F-PAR-001). Un parent peut modifier le sien (MP-001 § 3.5). */
final class EnregistrerParent
{
    use EnregistreAvecAudit, SaisitPersonne;

    /** @param  array<string, ?string>  $donnees  colonnes de parents */
    public function executer(User $auteur, array $donnees, ?ParentEleve $parent = null): ParentEleve
    {
        $operation = $parent === null ? 'parents.creer' : 'parents.modifier';
        Autorisation::exiger($auteur, $operation, $parent);

        $valides = Validator::make($donnees, [
            ...self::reglesPersonne(),
            'telephone_secondaire' => ['nullable', 'regex:/^\+?[0-9 ]{8,16}$/D'],
        ], self::messagesPersonne())->validate();

        $dossier = $parent === null ? new ParentEleve : ParentEleve::query()->findOrFail($parent->id);
        $this->enregistrer($auteur, $dossier, $valides, $operation);

        return $dossier;
    }
}
