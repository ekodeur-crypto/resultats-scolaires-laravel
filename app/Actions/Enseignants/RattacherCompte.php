<?php

namespace App\Actions\Enseignants;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Models\Enseignant;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\DB;

/** Relie un dossier d'enseignant à un compte enseignant déjà créé (F-ENS-001, RB-ADM-001). */
final class RattacherCompte
{
    use EnregistreAvecAudit, RefuseOperation;

    public function executer(User $auteur, Enseignant $enseignant, User $compte): Enseignant
    {
        // Le compte reçoit les accès du dossier : droit exigé sur tout l'établissement.
        Autorisation::exigerPartout($auteur, 'utilisateurs.creer_enseignant');

        return DB::transaction(function () use ($auteur, $enseignant, $compte): Enseignant {
            $dossier = Enseignant::query()->lockForUpdate()->findOrFail($enseignant->id);

            if ($dossier->user_id !== null || Enseignant::query()->where('user_id', $compte->id)->exists()) {
                $this->refuser('compte', 'Ce dossier ou ce compte est déjà rattaché.');
            }

            if (! $compte->fresh()->hasRole('enseignant')) {
                $this->refuser('compte', 'Ce compte n’est pas un compte enseignant.');
            }

            $this->enregistrer($auteur, $dossier, ['user_id' => $compte->id], 'enseignants.rattacher_compte');

            return $dossier;
        });
    }
}
