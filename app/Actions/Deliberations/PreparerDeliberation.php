<?php

namespace App\Actions\Deliberations;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\EtapeDecision;
use App\Enums\StatutDecision;
use App\Models\ClasseAnnuelle;
use App\Models\Decision;
use App\Models\Deliberation;
use App\Models\User;
use App\Models\VersionProgression;
use App\Support\Autorisation\Autorisation;
use App\Support\Deliberations\Propositions;
use App\Support\Resultats\ControleCalcul;
use App\Support\Resultats\SourceCalcul;

/**
 * Réunit les résultats annuels d'une classe et propose une décision par élève (F-DEL-001, F-DEL-002, F-ELE-004, RB-DEL-001).
 * On peut la refaire : les décisions validées ne bougent pas, les choix déjà faits restent (RB-CFG-002).
 */
final class PreparerDeliberation
{
    use EnregistreAvecAudit, ModifieAnnee;

    public function executer(User $auteur, ClasseAnnuelle $classe): Deliberation
    {
        Autorisation::exiger($auteur, 'deliberations.preparer', $classe);

        return $this->dansAnnee($classe->annee_scolaire_id, function ($annee) use ($auteur, $classe): Deliberation {
            $calcul = SourceCalcul::de($annee)->officiel($classe) ?? $this->refuser('calcul', 'Validez d’abord les résultats annuels de cette classe.');

            if (ControleCalcul::perime($calcul)) {
                $this->refuser('calcul', 'Des résultats ont changé : refaites le calcul annuel de cette classe.');
            }

            $version = VersionProgression::courante() ?? $this->refuser('progression', 'Validez d’abord les règles de passage de l’école.');
            $manque = Propositions::manque($version, $calcul);

            if ($manque !== null) {
                $this->refuser('classement', $manque);
            }

            $deliberation = Deliberation::query()->firstOrNew(['classe_annuelle_id' => $classe->id]);
            $this->enregistrer($auteur, $deliberation, [
                'calcul_id' => $calcul->id, 'version_progression_id' => $version->id, 'preparee_par_id' => $auteur->id, 'preparee_le' => now(),
            ], 'deliberations.preparer');

            foreach (Propositions::pour($version, $calcul) as ['resultat' => $resultat, 'regle' => $regle, 'explication' => $explication]) {
                // Un élève venu d'une autre classe suit sa classe actuelle.
                $decision = Decision::query()->firstOrNew(['inscription_id' => $resultat->inscription_id], ['statut' => StatutDecision::Proposee]);

                if ($decision->statut === StatutDecision::Validee) {
                    continue;
                }

                $nouvelle = ! $decision->exists || $decision->proposition_id !== $regle?->type_decision_id;
                $decision->fill([
                    'deliberation_id' => $deliberation->id, 'resultat_id' => $resultat->id,
                    'proposition_id' => $regle?->type_decision_id, 'regle_progression_id' => $regle?->id, 'explication' => $explication,
                ])->save();

                if ($nouvelle) {
                    $decision->operations()->create(['type' => EtapeDecision::PropositionAutomatique, 'type_decision_id' => $regle?->type_decision_id, 'auteur_id' => $auteur->id, 'date' => now()]);
                }
            }

            return $deliberation;
        });
    }
}
