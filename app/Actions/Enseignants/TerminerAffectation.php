<?php

namespace App\Actions\Enseignants;

use App\Actions\Concerns\AffecteEnseignant;
use App\Enums\StatutAffectation;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/**
 * Fixe le dernier jour d'une affectation (RB-ENS-006). L'accès s'arrête seul après ce jour ; ce que l'enseignant a déjà
 * saisi reste à son nom (RB-ENS-005).
 */
final class TerminerAffectation
{
    use AffecteEnseignant;

    /** @param  string  $fin  dernier jour inclus, en AAAA-MM-JJ */
    public function executer(User $auteur, Affectation $affectation, string $fin, ?string $motif = null): Affectation
    {
        Autorisation::exiger($auteur, 'affectations.modifier', $affectation);

        return $this->dansAnnee($affectation->annee_scolaire_id, function (AnneeScolaire $annee) use ($auteur, $affectation, $fin, $motif): Affectation {
            $actuelle = Affectation::query()->lockForUpdate()->findOrFail($affectation->id);

            Validator::make(['fin' => $fin], ['fin' => ['required', 'date_format:Y-m-d',
                'after_or_equal:'.$actuelle->debut->toDateString(), 'before_or_equal:'.$annee->date_fin->toDateString()]])->validate();

            if ($actuelle->statut === StatutAffectation::Terminee) {
                $this->refuser('affectation', 'Cette affectation est déjà terminée.');
            }

            $this->exigerLibre($actuelle, $actuelle->debut->toDateString(), $fin);
            $this->enregistrer($auteur, $actuelle, [
                'fin' => $fin,
                'statut' => $fin < today()->toDateString() ? StatutAffectation::Terminee : StatutAffectation::Active,
            ], 'affectations.modifier', $motif);

            return $actuelle;
        });
    }
}
