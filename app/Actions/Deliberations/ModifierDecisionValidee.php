<?php

namespace App\Actions\Deliberations;

use App\Actions\Concerns\TraiteDecision;
use App\Enums\EtapeDecision;
use App\Enums\StatutDecision;
use App\Enums\StatutInscription;
use App\Models\Decision;
use App\Models\Inscription;
use App\Models\TypeDecision;
use App\Models\User;
use App\Support\Autorisation\Autorisation;

/** Change une décision validée, avec un motif, tant que la nouvelle inscription n'est pas validée (décision 0013, P3, RB-DEL-005). */
final class ModifierDecisionValidee
{
    use TraiteDecision;

    /** @param  array{niveau_vise_id?: ?int, serie_visee_id?: ?int, motif: string}  $donnees */
    public function executer(User $auteur, Decision $decision, TypeDecision $type, array $donnees): Decision
    {
        Autorisation::exiger($auteur, 'deliberations.modifier_decision', $decision);

        return $this->dansAnnee($decision->deliberation->classeAnnuelle->annee_scolaire_id, function () use ($auteur, $decision, $type, $donnees): Decision {
            $actuelle = Decision::query()->findOrFail($decision->id);

            if ($actuelle->statut !== StatutDecision::Validee) {
                $this->refuser('decision', 'Cette décision n’est pas encore validée.');
            }

            $preparee = $actuelle->inscriptionsPreparees()->where('statut', '!=', StatutInscription::Annulee)->first();

            if ($preparee !== null && ! in_array($preparee->statut, [StatutInscription::EnPreparation, StatutInscription::EnAttenteValidation], true)) {
                $this->refuser('inscription', 'La nouvelle inscription est déjà validée : la décision ne change plus.');
            }

            $this->retenir($auteur, $actuelle, $type->id, $donnees, EtapeDecision::Modification, 'deliberations.modifier_decision');

            if ($preparee !== null) {
                // L'inscription préparée ne correspond plus : elle s'annule, on en prépare une autre.
                $this->dansAnnee($preparee->annee_scolaire_id, fn () => $this->enregistrer($auteur, Inscription::query()->lockForUpdate()->findOrFail($preparee->id),
                    ['statut' => StatutInscription::Annulee], 'inscriptions.annuler', $actuelle->motif));
            }

            return $actuelle;
        });
    }
}
