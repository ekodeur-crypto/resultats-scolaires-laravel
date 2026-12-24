<?php

namespace App\Actions\Deliberations;

use App\Actions\Concerns\SauvegardeAvant;
use App\Actions\Concerns\TraiteDecision;
use App\Enums\OperationCritique;
use App\Enums\StatutDecision;
use App\Models\Deliberation;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Validation\ValidationException;

/** Rend définitives les décisions d'une classe, ou de quelques élèves (F-DEL-003, F-DEL-005, F-ELE-004, RB-DEL-003, RB-DEL-006, REC-018). */
final class ValiderDeliberation
{
    use SauvegardeAvant, TraiteDecision;

    /**
     * Tout ou rien : une seule décision refusée annule les autres.
     *
     * @param  array<int, array{type_decision_id?: ?int, niveau_vise_id?: ?int, serie_visee_id?: ?int, motif?: ?string}>  $choix  par décision ; absente : la proposition est confirmée
     * @param  ?list<int>  $seulement  décisions à valider ; null : toutes celles qui restent
     */
    public function executer(User $auteur, Deliberation $deliberation, array $choix = [], ?array $seulement = null): Deliberation
    {
        Autorisation::exiger($auteur, 'deliberations.valider', $deliberation);
        $valider = fn (): Deliberation => $this->validerTout($auteur, $deliberation, $choix, $seulement);
        $this->sauvegarderAvant($auteur, OperationCritique::ValidationDecisions, $valider);

        return $valider();
    }

    /**
     * @param  array<int, array<string, mixed>>  $choix
     * @param  ?list<int>  $seulement
     */
    private function validerTout(User $auteur, Deliberation $deliberation, array $choix, ?array $seulement): Deliberation
    {
        return $this->dansAnnee($deliberation->classeAnnuelle->annee_scolaire_id, function () use ($auteur, $deliberation, $choix, $seulement): Deliberation {
            $actuelle = Deliberation::query()->findOrFail($deliberation->id);
            $this->exigerResultatsAJour($actuelle);
            // On part des élèves de la classe, pas des identifiants reçus (SEC-003).
            $decisions = $actuelle->decisions()->with(['resultat', 'deliberation.classeAnnuelle', 'deliberation.versionProgression.parcours'])
                ->where('statut', '!=', StatutDecision::Validee)->when($seulement !== null, fn ($q) => $q->whereKey($seulement))->orderBy('id')->get();
            $erreurs = [];

            if ($decisions->isEmpty()) {
                $this->refuser('decisions', 'Aucune décision à valider.');
            }

            foreach ($decisions as $decision) {
                try {
                    $this->valider($auteur, $decision, $choix[$decision->id] ?? []);
                } catch (ValidationException $refus) {
                    foreach ($refus->errors() as $champ => $messages) {
                        $erreurs["decisions.{$decision->id}.{$champ}"] = $messages;
                    }
                }
            }

            return $erreurs === [] ? $actuelle : throw ValidationException::withMessages($erreurs);
        });
    }
}
