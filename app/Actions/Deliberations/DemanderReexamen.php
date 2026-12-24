<?php

namespace App\Actions\Deliberations;

use App\Actions\Concerns\TraiteDecision;
use App\Enums\EtapeDecision;
use App\Enums\StatutDecision;
use App\Models\Decision;
use App\Models\User;
use App\Support\Autorisation\Autorisation;

/** Renvoie une proposition à l'étude au lieu de la valider (F-ELE-004). */
final class DemanderReexamen
{
    use TraiteDecision;

    public function executer(User $auteur, Decision $decision, string $motif): Decision
    {
        Autorisation::exiger($auteur, 'deliberations.valider', $decision);

        return $this->dansAnnee($decision->deliberation->classeAnnuelle->annee_scolaire_id, function () use ($auteur, $decision, $motif): Decision {
            $actuelle = Decision::query()->findOrFail($decision->id);

            if ($actuelle->statut !== StatutDecision::Proposee) {
                $this->refuser('decision', 'Seule une décision proposée peut être réexaminée.');
            }

            if (blank($motif)) {
                $this->refuser('motif', 'Indiquez ce qu’il faut réexaminer.');
            }

            $this->enregistrer($auteur, $actuelle, ['statut' => StatutDecision::AReexaminer], 'deliberations.reexaminer', $motif);
            $actuelle->operations()->create(['type' => EtapeDecision::Reexamen, 'motif' => trim($motif), 'auteur_id' => $auteur->id, 'date' => now()]);

            return $actuelle;
        });
    }
}
