<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutClasse;
use App\Enums\StatutInscription;
use App\Models\ClasseAnnuelle;
use App\Models\User;
use App\Support\Autorisation\Autorisation;

/** Ferme ou rouvre une classe pour une année (F-PED-003). Une classe qui a des élèves ne se ferme pas. */
final class ChangerStatutClasse
{
    use EnregistreAvecAudit, ModifieAnnee;

    public function executer(User $auteur, ClasseAnnuelle $classe, StatutClasse $statut): void
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_classes');

        $this->dansAnnee($classe->annee_scolaire_id, function () use ($auteur, $classe, $statut): void {
            $actuelle = ClasseAnnuelle::query()->findOrFail($classe->id);

            if ($statut === StatutClasse::Fermee
                && $actuelle->inscriptions()->whereNotIn('statut', [StatutInscription::Annulee, StatutInscription::Terminee])->exists()) {
                $this->refuser('statut', 'Des élèves sont inscrits dans cette classe : changez-les de classe d’abord.');
            }

            $this->enregistrer($auteur, $actuelle, ['statut' => $statut], 'configuration.configurer_classes');
        });

        $classe->refresh();
    }
}
