<?php

namespace App\Actions\AnneesScolaires;

use App\Actions\Concerns\ModifieAnnee;
use App\Actions\Concerns\SauvegardeAvant;
use App\Enums\OperationCritique;
use App\Enums\StatutAnnee;
use App\Enums\StatutReprise;
use App\Enums\TypeOperationAnnee;
use App\Models\AnneeScolaire;
use App\Models\RepriseConfiguration;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;

/**
 * Fait d'une année l'année courante (F-ANN-003). L'ancienne n'est plus courante, mais reste active jusqu'à sa
 * clôture (lot 10). Aucun élève n'est inscrit ni promu (RB-ANN-004).
 */
final class ActiverAnnee
{
    use ModifieAnnee, SauvegardeAvant;

    public function executer(User $auteur, AnneeScolaire $annee): AnneeScolaire
    {
        Autorisation::exigerPartout($auteur, 'annees.activer');
        $activer = fn (): AnneeScolaire => $this->activer($auteur, $annee);
        $this->sauvegarderAvant($auteur, OperationCritique::ActivationAnnee, $activer);

        return $activer();
    }

    private function activer(User $auteur, AnneeScolaire $annee): AnneeScolaire
    {
        return $this->dansAnnee($annee->id, function (AnneeScolaire $annee) use ($auteur): AnneeScolaire {
            if ($annee->est_courante) {
                $this->refuser('annee', 'Cette année est déjà l’année courante.');
            }

            $periodes = $annee->periodes()->get();

            if ($periodes->isEmpty() || $periodes->count() !== $periodes->first()->type->nombre()) {
                $this->refuser('periodes', 'Indiquez d’abord les dates des trimestres ou des semestres.');
            }

            if (RepriseConfiguration::query()->where('cible_id', $annee->id)->where('statut', StatutReprise::Preparee)->exists()) {
                $this->refuser('reprise', 'Une reprise attend : validez-la ou annulez-la d’abord.');
            }

            $avant = $annee->statut;
            $ancienne = AnneeScolaire::query()->where('est_courante', true)->lockForUpdate()->first();
            $ancienne?->update(['est_courante' => false]);
            $annee->update(['statut' => StatutAnnee::Active, 'est_courante' => true]);

            $annee->operations()->create([
                'user_id' => $auteur->id,
                'operation' => TypeOperationAnnee::Activation,
                'statut_avant' => $avant,
                'statut_apres' => StatutAnnee::Active,
                'effectuee_le' => now(),
            ]);

            Journal::operation('annees.activer', "annee_scolaire:{$annee->id}", $auteur,
                ['annee_courante' => $ancienne?->intitule], ['annee_courante' => $annee->intitule]);

            return $annee;
        });
    }
}
