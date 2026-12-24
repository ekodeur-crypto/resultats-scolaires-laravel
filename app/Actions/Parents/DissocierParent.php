<?php

namespace App\Actions\Parents;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Enums\StatutAssociation;
use App\Models\AssociationParentale;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\DB;

/** Retire une association : le parent ne voit plus l'élève, la ligne reste dans l'historique (RB-PAR-001, RB-PAR-005). */
final class DissocierParent
{
    use EnregistreAvecAudit, RefuseOperation;

    public function executer(User $auteur, AssociationParentale $association, string $motif): AssociationParentale
    {
        Autorisation::exiger($auteur, 'parents.dissocier', $association->eleve()->firstOrFail());

        return DB::transaction(function () use ($auteur, $association, $motif): AssociationParentale {
            $actuelle = AssociationParentale::query()->lockForUpdate()->findOrFail($association->id);

            if ($actuelle->statut !== StatutAssociation::Active) {
                $this->refuser('association', 'Cette association est déjà retirée.');
            }

            if (blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif.');
            }

            $this->enregistrer($auteur, $actuelle, [
                'statut' => StatutAssociation::Retiree,
                'contact_principal' => false,
                'fin' => today()->toDateString(),
                'motif_fin' => $motif,
            ], 'parents.dissocier', $motif);

            return $actuelle;
        });
    }
}
