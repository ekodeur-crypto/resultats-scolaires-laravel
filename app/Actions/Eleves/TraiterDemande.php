<?php

namespace App\Actions\Eleves;

use App\Actions\Concerns\PlaceDansUneClasse;
use App\Enums\StatutChangement;
use App\Models\ChangementClasse;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Autorisation\Autorisation;

/** Valide, refuse ou annule une demande de changement de classe (F-ELE-006, RB-ELE-007, MCD page 8). */
final class TraiterDemande
{
    use PlaceDansUneClasse;

    /** @param  ?string  $motif  obligatoire pour un refus */
    public function executer(User $auteur, ChangementClasse $demande, StatutChangement $decision, ?string $motif = null): ChangementClasse
    {
        $annuler = $decision === StatutChangement::Annulee;
        $permission = $annuler ? 'eleves.modifier' : 'eleves.traiter_transfert';
        $inscription = $demande->inscription()->firstOrFail();
        Autorisation::exiger($auteur, $permission, $inscription);

        if ($decision === StatutChangement::Validee) {
            Autorisation::exiger($auteur, $permission, $demande->nouvelle()->firstOrFail());
        }

        return $this->dansAnnee($inscription->annee_scolaire_id, function () use ($auteur, $demande, $decision, $motif, $annuler, $permission): ChangementClasse {
            $actuelle = ChangementClasse::query()->lockForUpdate()->findOrFail($demande->id);

            if ($actuelle->statut !== StatutChangement::Demande || $decision === StatutChangement::Demande) {
                $this->refuser('demande', 'Cette demande est déjà traitée.');
            }

            if ($decision === StatutChangement::Refusee && blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif du refus.');
            }

            if ($decision === StatutChangement::Validee) {
                $inscription = Inscription::query()->lockForUpdate()->findOrFail($actuelle->inscription_id);
                $date = $actuelle->date_effet->toDateString();

                if ($date > today()->toDateString()) {
                    $this->refuser('date_effet', 'Cette demande se valide à partir du '.$actuelle->date_effet->format('d/m/Y').'.');
                }

                $this->controlerChangement($inscription, $actuelle->nouvelle, $date);
                $this->exigerPlace($actuelle->nouvelle_id);
                $this->enregistrer($auteur, $inscription, ['classe_annuelle_id' => $actuelle->nouvelle_id], $permission, $actuelle->motif);
            }

            $this->enregistrer($auteur, $actuelle, ['statut' => $decision, 'traite_le' => now()], $annuler ? 'eleves.annuler_demande' : $permission, $motif);

            return $actuelle;
        });
    }
}
