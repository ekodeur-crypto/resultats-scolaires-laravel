<?php

namespace App\Actions\Deliberations;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\EffetDecision;
use App\Enums\StatutDecision;
use App\Enums\StatutInscription;
use App\Enums\TypeInscription;
use App\Models\AnneeScolaire;
use App\Models\Deliberation;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Collection;

/**
 * Prépare les inscriptions de l'année suivante à partir des décisions validées (F-DEL-006, F-ELE-004, F-ELE-005,
 * RB-DEL-008, RB-ELE-005, RB-ELE-006, REC-008). La classe reste à choisir, et l'ancienne inscription ne change pas.
 */
final class PreparerInscriptions
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @return Collection<int, Inscription> inscriptions créées ; relancer ne prépare que celles qui manquent */
    public function executer(User $auteur, Deliberation $deliberation): Collection
    {
        Autorisation::exiger($auteur, 'eleves.creer', $deliberation->classeAnnuelle);
        $suivante = AnneeScolaire::query()->where('date_debut', '>', $deliberation->classeAnnuelle->anneeScolaire->date_fin->toDateString())->orderBy('date_debut')->first()
            ?? $this->refuser('annee', 'Créez d’abord l’année scolaire suivante.');

        return $this->dansAnnee($suivante->id, function () use ($auteur, $deliberation, $suivante): Collection {
            return $deliberation->decisions()->with(['choix', 'inscription'])
                ->where('statut', StatutDecision::Validee)->whereNotNull('niveau_vise_id')
                ->whereDoesntHave('inscription.depart')
                ->whereDoesntHave('inscription.eleve.inscriptions', fn ($q) => $q->where('annee_scolaire_id', $suivante->id)->where('statut', '!=', StatutInscription::Annulee))
                ->orderBy('id')->get()
                ->map(function ($decision) use ($auteur, $suivante): Inscription {
                    $inscription = new Inscription(['eleve_id' => $decision->inscription->eleve_id, 'annee_scolaire_id' => $suivante->id]);
                    $this->enregistrer($auteur, $inscription, [
                        'decision_id' => $decision->id,
                        'type' => $decision->choix->effet === EffetDecision::MemeNiveau ? TypeInscription::Redoublement : TypeInscription::Passage,
                        'statut' => StatutInscription::EnPreparation,
                        'date_inscription' => today()->toDateString(),
                        'date_effet' => $suivante->date_debut->toDateString(),
                    ], 'inscriptions.preparer');

                    return $inscription;
                });
        });
    }
}
