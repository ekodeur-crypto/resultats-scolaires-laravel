<?php

namespace App\Actions\Concerns;

use App\Enums\StatutChangement;
use App\Enums\StatutClasse;
use App\Enums\StatutInscription;
use App\Models\ChangementClasse;
use App\Models\ClasseAnnuelle;
use App\Models\Inscription;

/** Contrôles avant de placer un élève dans une classe. À appeler dans dansAnnee() : l'année verrouillée garde l'effectif juste. */
trait PlaceDansUneClasse
{
    use EnregistreAvecAudit, ModifieAnnee;

    private function exigerPlace(int $classeId): void
    {
        $classe = ClasseAnnuelle::query()->findOrFail($classeId);

        if ($classe->statut !== StatutClasse::Ouverte) {
            $this->refuser('classe', 'Cette classe est fermée.');
        }

        // Un élève suspendu garde sa place.
        $occupees = $classe->inscriptions()->whereIn('statut', [StatutInscription::Validee, StatutInscription::Suspendue])->count();

        if ($classe->effectif_maximum !== null && $occupees >= $classe->effectif_maximum) {
            $this->refuser('classe', "La classe {$classe->libelle} est complète ({$classe->effectif_maximum} élèves).");
        }
    }

    /** Un changement part de la classe actuelle vers une autre classe de la même année (F-ELE-006). */
    private function controlerChangement(Inscription $inscription, ClasseAnnuelle $nouvelle, string $date): void
    {
        if ($inscription->statut !== StatutInscription::Validee) {
            $this->refuser('inscription', 'Seule une inscription validée peut changer de classe.');
        }

        if ($nouvelle->id === $inscription->classe_annuelle_id || $nouvelle->annee_scolaire_id !== $inscription->annee_scolaire_id) {
            $this->refuser('classe', 'Choisissez une autre classe de la même année.');
        }

        $dernier = $inscription->changementsClasse()->where('statut', StatutChangement::Validee)->max('date_effet');

        if ($date < max($inscription->date_effet->toDateString(), substr((string) $dernier, 0, 10))) {
            $this->refuser('date_effet', 'Cette date est avant l’arrivée de l’élève dans sa classe actuelle.');
        }

        if ($date > $inscription->anneeScolaire->date_fin->toDateString()) {
            $this->refuser('date_effet', 'Cette date sort de l’année scolaire.');
        }
    }

    private function refuserSiDemande(Inscription $inscription): void
    {
        if (ChangementClasse::query()->where('inscription_id', $inscription->id)->where('statut', StatutChangement::Demande)->exists()) {
            $this->refuser('inscription', 'Une demande de changement attend déjà : traitez-la d’abord.');
        }
    }
}
