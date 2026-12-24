<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Models\MatiereEnseignee;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Change le barème par défaut, le caractère obligatoire ou l'ordre d'une matière, pour une seule année (F-PED-004). */
final class ModifierMatiereEnseignee
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array{bareme_id?: ?int, obligatoire?: bool, ordre_affichage?: ?int}  $donnees  seuls les champs donnés changent */
    public function executer(User $auteur, MatiereEnseignee $matiere, array $donnees): MatiereEnseignee
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_matieres');

        return $this->dansAnnee($matiere->annee_scolaire_id, function () use ($auteur, $matiere, $donnees): MatiereEnseignee {
            $actuelle = MatiereEnseignee::query()->findOrFail($matiere->id);
            $this->enregistrer($auteur, $actuelle, Validator::make($donnees, EnseignerMatiere::reglages())->validate(), 'configuration.configurer_matieres');

            return $actuelle;
        });
    }
}
