<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutAnnee;
use App\Models\AnneeScolaire;
use App\Models\Coefficient;
use App\Models\MatiereEnseignee;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * Fixe ou change un coefficient (F-PED-005, RB-PED-003, RB-PED-004). Le premier vaut dès le début de l'année. Ensuite,
 * un changement ferme l'ancien la veille et ne vaut jamais pour des jours déjà passés (RB-PED-005).
 * Zéro : la matière s'affiche au bulletin sans compter dans la moyenne générale (décision 0017).
 */
final class DefinirCoefficient
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array{valeur: string, applicable_du?: ?string, motif?: ?string}  $donnees  valeur en texte, virgule ou point ; date en AAAA-MM-JJ */
    public function executer(User $auteur, MatiereEnseignee $matiere, array $donnees): Coefficient
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_coefficients');

        $valides = Validator::make($donnees, [
            'valeur' => ['bail', 'required', 'string', 'regex:/^\d{1,3}([.,]\d{1,2})?$/D'],
            'applicable_du' => ['nullable', 'date_format:Y-m-d'],
            'motif' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return $this->dansAnnee($matiere->annee_scolaire_id, function (AnneeScolaire $annee) use ($auteur, $matiere, $valides): Coefficient {
            $dernier = Coefficient::query()->where('matiere_enseignee_id', $matiere->id)->orderByDesc('applicable_du')->first();
            $debut = $annee->date_debut->toDateString();
            $enCours = $annee->statut === StatutAnnee::Active;
            $jour = $valides['applicable_du'] ?? ($dernier !== null && $enCours ? max($debut, today()->toDateString()) : $debut);

            if ($jour < $debut || $jour > $annee->date_fin->toDateString()) {
                $this->refuser('applicable_du', 'Cette date sort de l’année scolaire.');
            }

            if ($dernier === null && $jour !== $debut) {
                $this->refuser('applicable_du', 'Le premier coefficient vaut dès le début de l’année.');
            }

            if ($dernier !== null && $enCours && $jour < today()->toDateString()) {
                $this->refuser('applicable_du', 'Un changement ne vaut pas pour des jours déjà passés.');
            }

            if ($dernier !== null && $jour < $dernier->applicable_du->toDateString()) {
                $this->refuser('applicable_du', 'Un changement plus récent existe déjà.');
            }

            $valeurs = ['valeur' => str_replace(',', '.', $valides['valeur']), 'motif' => $valides['motif'] ?? null];

            // Même date : on corrige la ligne, le journal garde l'ancienne valeur.
            if ($dernier?->applicable_du->toDateString() === $jour) {
                $this->enregistrer($auteur, $dernier, $valeurs, 'configuration.configurer_coefficients');

                return $dernier;
            }

            if ($dernier !== null) {
                $this->enregistrer($auteur, $dernier, ['applicable_au' => Carbon::parse($jour)->subDay()->toDateString()], 'configuration.configurer_coefficients');
            }

            $nouveau = new Coefficient(['matiere_enseignee_id' => $matiere->id, 'applicable_du' => $jour]);
            $this->enregistrer($auteur, $nouveau, $valeurs, 'configuration.configurer_coefficients');

            return $nouveau;
        });
    }
}
