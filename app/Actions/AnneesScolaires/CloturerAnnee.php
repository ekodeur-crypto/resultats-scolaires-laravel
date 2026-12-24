<?php

namespace App\Actions\AnneesScolaires;

use App\Actions\Concerns\ModifieAnnee;
use App\Actions\Concerns\SauvegardeAvant;
use App\Enums\OperationCritique;
use App\Enums\StatutAnnee;
use App\Enums\TypeOperationAnnee;
use App\Models\AnneeScolaire;
use App\Models\User;
use App\Support\AnneesScolaires\ControleCloture;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;

/**
 * Clôture une année : elle ne se modifie plus, elle se consulte (F-ANN-005, RB-ANN-005, RB-ANN-007).
 * Elle reste l'année affichée jusqu'à l'activation de la suivante (décision 0016, V2).
 */
final class CloturerAnnee
{
    use ModifieAnnee, SauvegardeAvant;

    /** @param  bool  $malgreBlocages  procédure exceptionnelle : le proviseur passe outre, avec un motif (V1) */
    public function executer(User $auteur, AnneeScolaire $annee, ?string $motif = null, bool $malgreBlocages = false): AnneeScolaire
    {
        Autorisation::exigerPartout($auteur, 'annees.cloturer');
        $this->verifier($annee->fresh(), $motif, $malgreBlocages);
        $this->sauvegarderAvant($auteur, OperationCritique::Cloture);

        return $this->dansAnnee($annee->id, function (AnneeScolaire $actuelle) use ($auteur, $motif, $malgreBlocages): AnneeScolaire {
            // Refait sous verrou : une note a pu changer pendant la sauvegarde.
            $controle = $this->verifier($actuelle, $motif, $malgreBlocages);
            $motif = blank($motif) ? 'Aucun point bloquant.' : trim($motif);
            $actuelle->update(['statut' => StatutAnnee::Cloturee]);
            $actuelle->operations()->create([
                'user_id' => $auteur->id,
                'operation' => TypeOperationAnnee::Cloture,
                'statut_avant' => StatutAnnee::Active,
                'statut_apres' => StatutAnnee::Cloturee,
                'motif' => $motif,
                'anomalies' => $controle->anomalies(),
                'effectuee_le' => now(),
            ]);
            Journal::operation('annees.cloturer', "annee_scolaire:{$actuelle->id}", $auteur,
                ['statut' => StatutAnnee::Active->value], ['statut' => StatutAnnee::Cloturee->value, ...$controle->anomalies()], $motif);

            return $actuelle;
        });
    }

    private function verifier(AnneeScolaire $annee, ?string $motif, bool $malgreBlocages): ControleCloture
    {
        if ($annee->statut !== StatutAnnee::Active) {
            $this->refuser('annee', $annee->statut === StatutAnnee::Cloturee ? 'Cette année est déjà clôturée.' : 'Une année en préparation ne se clôture pas.');
        }

        $controle = ControleCloture::lire($annee);

        if ($controle->bloquants !== [] && ! $malgreBlocages) {
            $this->refuser('annee', implode(' ', $controle->bloquants));
        }

        if ($controle->bloquants !== [] && blank($motif)) {
            $this->refuser('motif', 'Indiquez pourquoi vous clôturez malgré les points bloquants.');
        }

        return $controle;
    }
}
