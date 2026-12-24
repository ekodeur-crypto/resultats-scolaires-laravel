<?php

namespace App\Actions\Publication;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Enums\Declencheur;
use App\Enums\EtatPublication;
use App\Enums\StatutCalcul;
use App\Enums\TypeOperationPublication;
use App\Models\AnneeScolaire;
use App\Models\OperationPublication;
use App\Models\PublicationClasse;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Notifications\Diffusion;
use App\Support\Resultats\ControleCalcul;
use Illuminate\Support\Facades\DB;

/**
 * Suspend, retire ou reprend une publication (F-PUB-006, RB-PUB-005, RB-PUB-006). Les résultats et les versions restent.
 * Possible aussi pour une année clôturée : cacher une erreur ne modifie aucune donnée scolaire.
 */
final class ChangerEtatPublication
{
    use EnregistreAvecAudit, RefuseOperation;

    public function executer(User $auteur, PublicationClasse $publication, EtatPublication $vers, ?string $motif = null): PublicationClasse
    {
        [$permission, $type, $depuis] = match ($vers) {
            EtatPublication::Suspendue => ['publications.suspendre', TypeOperationPublication::Suspendue, [EtatPublication::Publiee]],
            EtatPublication::Retiree => ['publications.retirer', TypeOperationPublication::Retiree, [EtatPublication::Publiee, EtatPublication::Suspendue]],
            EtatPublication::Publiee => ['publications.publier', TypeOperationPublication::Reprise, [EtatPublication::Suspendue]],
        };
        Autorisation::exiger($auteur, $permission, $publication);

        [$actuelle, $visible] = DB::transaction(function () use ($auteur, $publication, $vers, $motif, $permission, $type, $depuis): array {
            // Même verrou que la publication : les deux ne se croisent pas.
            AnneeScolaire::query()->lockForUpdate()->findOrFail($publication->publication->annee_scolaire_id);
            $actuelle = PublicationClasse::query()->lockForUpdate()->findOrFail($publication->id);
            $reprise = $vers === EtatPublication::Publiee;

            if (! in_array($actuelle->statut, $depuis, true)) {
                $this->refuser('statut', 'Cette publication est déjà « '.$actuelle->statut->libelle().' ».');
            }

            if (! $actuelle->resultats()->where('courant', true)->exists()) {
                $this->refuser('statut', 'Cette publication est remplacée par une plus récente.');
            }

            if (! $reprise && blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif.');
            }

            if ($reprise && ($actuelle->calcul->statut !== StatutCalcul::Valide || ControleCalcul::perime($actuelle->calcul))) {
                $this->refuser('calcul', 'Ces résultats ont changé depuis : publiez la nouvelle version.');
            }

            $visible = $actuelle->statut === EtatPublication::Publiee;
            $this->enregistrer($auteur, $actuelle, ['statut' => $vers], $reprise ? 'publications.reprendre' : $permission, $motif);
            OperationPublication::query()->create(['publication_classe_id' => $actuelle->id, 'type' => $type, 'motif' => blank($motif) ? null : trim($motif), 'auteur_id' => $auteur->id, 'date' => now()]);

            return [$actuelle, $visible];
        });

        // Retirer une publication déjà suspendue ne change rien pour les familles.
        if ($visible || $vers === EtatPublication::Publiee) {
            Diffusion::prevenir($auteur, $visible ? Declencheur::ResultatSuspendu : Declencheur::PublicationResultat, $actuelle->resultats()->where('courant', true)->get());
        }

        return $actuelle;
    }
}
