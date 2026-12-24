<?php

namespace App\Actions\Deliberations;

use App\Actions\Concerns\TraiteDecision;
use App\Enums\EtapeDecision;
use App\Enums\StatutDecision;
use App\Models\Decision;
use App\Models\TypeDecision;
use App\Models\User;
use App\Support\Autorisation\Autorisation;

/** Propose une autre décision que la plateforme. Elle attend la validation du proviseur (RB-DEL-003 à 005). */
final class ProposerDecision
{
    use TraiteDecision;

    /** @param  array{niveau_vise_id?: ?int, serie_visee_id?: ?int, motif?: ?string}  $donnees */
    public function executer(User $auteur, Decision $decision, TypeDecision $type, array $donnees = []): Decision
    {
        Autorisation::exiger($auteur, 'deliberations.proposer', $decision);

        return $this->dansAnnee($decision->deliberation->classeAnnuelle->annee_scolaire_id, function () use ($auteur, $decision, $type, $donnees): Decision {
            $actuelle = Decision::query()->findOrFail($decision->id);

            if ($actuelle->statut === StatutDecision::Validee) {
                $this->refuser('decision', 'Cette décision est déjà validée.');
            }

            $this->retenir($auteur, $actuelle, $type->id, $donnees, EtapeDecision::Proposition, 'deliberations.proposer');

            return $actuelle;
        });
    }
}
