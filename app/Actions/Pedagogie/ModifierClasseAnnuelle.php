<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Models\ClasseAnnuelle;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Change le libellé ou l'effectif maximum d'une classe pour une seule année (F-PED-003, RB-ANN-002). */
final class ModifierClasseAnnuelle
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array{libelle: string, effectif_maximum?: ?int}  $donnees */
    public function executer(User $auteur, ClasseAnnuelle $classe, array $donnees): ClasseAnnuelle
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_classes');

        return $this->dansAnnee($classe->annee_scolaire_id, function () use ($auteur, $classe, $donnees): ClasseAnnuelle {
            $actuelle = ClasseAnnuelle::query()->findOrFail($classe->id);
            $this->enregistrer($auteur, $actuelle, Validator::make($donnees, self::regles())->validate(), 'configuration.configurer_classes');

            return $actuelle;
        });
    }

    /** @return array<string, list<string>> */
    public static function regles(bool $libelleRequis = true): array
    {
        return [
            'libelle' => [$libelleRequis ? 'required' : 'nullable', 'string', 'max:120'],
            'effectif_maximum' => ['nullable', 'integer', 'between:1,999'],
        ];
    }
}
