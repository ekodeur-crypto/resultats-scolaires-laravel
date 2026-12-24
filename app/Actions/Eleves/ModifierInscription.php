<?php

namespace App\Actions\Eleves;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutClasse;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Corrige une inscription avant sa validation. Après, on passe par un changement de classe (F-ELE-003, RB-ELE-007). */
final class ModifierInscription
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array{date_effet: string, decision_administrative?: ?string}  $donnees  date en AAAA-MM-JJ */
    public function executer(User $auteur, Inscription $inscription, ClasseAnnuelle $classe, array $donnees): Inscription
    {
        Autorisation::exiger($auteur, 'eleves.creer', $inscription);
        Autorisation::exiger($auteur, 'eleves.creer', $classe);

        return $this->dansAnnee($inscription->annee_scolaire_id, function (AnneeScolaire $annee) use ($auteur, $inscription, $classe, $donnees): Inscription {
            $actuelle = Inscription::query()->findOrFail($inscription->id);

            if (! in_array($actuelle->statut, [StatutInscription::EnPreparation, StatutInscription::EnAttenteValidation], true)) {
                $this->refuser('inscription', 'Cette inscription n’est plus en préparation.');
            }

            if ($classe->annee_scolaire_id !== $annee->id || $classe->fresh()->statut !== StatutClasse::Ouverte) {
                $this->refuser('classe', 'Choisissez une classe ouverte de la même année.');
            }

            $decision = $actuelle->decision;

            // La décision fixe le niveau et la série ; seule la classe reste à choisir (décision 0013, P2).
            if ($decision !== null && ($classe->niveau_id !== $decision->niveau_vise_id
                || ($decision->serie_visee_id !== null && $classe->serie_id !== $decision->serie_visee_id))) {
                $this->refuser('classe', 'Choisissez une classe du niveau et de la série décidés.');
            }

            $valides = Validator::make($donnees, [
                'date_effet' => ['required', 'date_format:Y-m-d',
                    'after_or_equal:'.$annee->date_debut->toDateString(), 'before_or_equal:'.$annee->date_fin->toDateString()],
                'decision_administrative' => ['nullable', 'string', 'max:1000'],
            ])->validate();

            $this->enregistrer($auteur, $actuelle, ['classe_annuelle_id' => $classe->id, ...$valides], 'inscriptions.preparer');

            return $actuelle;
        });
    }
}
