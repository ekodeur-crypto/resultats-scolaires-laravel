<?php

namespace App\Actions\Eleves;

use App\Actions\Concerns\PlaceDansUneClasse;
use App\Enums\StatutInscription;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Autorisation\Autorisation;

/**
 * Soumet, valide, annule, suspend ou reprend une inscription, selon les passages prévus par le MCD (page 8).
 * Elle se termine par un départ (EnregistrerDepart) ou à la clôture de l'année (lot 10) (RB-ELE-004, SEC-004).
 */
final class ChangerStatutInscription
{
    use PlaceDansUneClasse;

    public function executer(User $auteur, Inscription $inscription, StatutInscription $statut, ?string $motif = null): Inscription
    {
        $soumettre = $statut === StatutInscription::EnAttenteValidation;
        Autorisation::exiger($auteur, $soumettre ? 'eleves.creer' : 'inscriptions.valider', $inscription);

        return $this->dansAnnee($inscription->annee_scolaire_id, function () use ($auteur, $inscription, $statut, $motif): Inscription {
            $actuelle = Inscription::query()->lockForUpdate()->findOrFail($inscription->id);

            $operation = match ([$actuelle->statut, $statut]) {
                [StatutInscription::EnPreparation, StatutInscription::EnAttenteValidation] => 'inscriptions.soumettre',
                [StatutInscription::EnAttenteValidation, StatutInscription::Validee] => 'inscriptions.valider',
                [StatutInscription::EnPreparation, StatutInscription::Annulee],
                [StatutInscription::EnAttenteValidation, StatutInscription::Annulee] => 'inscriptions.annuler',
                [StatutInscription::Validee, StatutInscription::Suspendue] => 'inscriptions.suspendre',
                [StatutInscription::Suspendue, StatutInscription::Validee] => 'inscriptions.reprendre',
                default => $this->refuser('statut', "Une inscription « {$actuelle->statut->libelle()} » ne peut pas devenir « {$statut->libelle()} »."),
            };

            if (in_array($statut, [StatutInscription::Annulee, StatutInscription::Suspendue], true) && blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif.');
            }

            $donnees = ['statut' => $statut];

            if ($operation === 'inscriptions.valider') {
                $this->exigerPlace($actuelle->classe_annuelle_id ?? $this->refuser('classe', 'Choisissez d’abord une classe.'));
                $donnees['validee_le'] = now();
            }

            $this->enregistrer($auteur, $actuelle, $donnees, $operation, $motif);

            return $actuelle;
        });
    }
}
