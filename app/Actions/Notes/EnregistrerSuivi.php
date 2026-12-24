<?php

namespace App\Actions\Notes;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutInscription;
use App\Models\Inscription;
use App\Models\Periode;
use App\Models\SuiviScolaire;
use App\Models\User;
use App\Support\Bulletins\ContenuBulletin;
use App\Support\Bulletins\MiseEnPage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Retards, absences, félicitations… d'un élève pour une période, selon les rubriques du bulletin. Facultatif (décision 0017). */
final class EnregistrerSuivi
{
    use EnregistreAvecAudit, ModifieAnnee;

    /**
     * @param  array<string, ?string>  $valeurs  par clé de rubrique
     * @param  list<string>  $distinctions  clés cochées
     */
    public function executer(User $auteur, Inscription $inscription, Periode $periode, array $valeurs, array $distinctions): SuiviScolaire
    {
        $compte = $auteur->fresh();

        // MP-001 n'a pas de droit pour ce suivi : comme l'appréciation générale, il revient au titulaire et au proviseur (décision 0011, N5).
        if (! $compte->estActif() || (! $compte->hasRole('proviseur') && $inscription->fresh()->classeAnnuelle->titulaire?->user_id !== $compte->id)) {
            throw new AuthorizationException('Vous n’avez pas ce droit pour cet élève.');
        }

        $mise = ContenuBulletin::modele()?->mise_en_page ?? $this->refuser('modele', 'Enregistrez d’abord le modèle du bulletin.');
        $mise = MiseEnPage::normaliser($mise);
        Validator::make(['valeurs' => $valeurs, 'distinctions' => $distinctions], [
            'valeurs' => ['array:'.implode(',', array_column($mise['rubriques'], 'cle'))],
            'valeurs.*' => ['nullable', 'string', 'max:40'],
            'distinctions' => ['array', 'list'],
            'distinctions.*' => ['string', 'distinct', Rule::in(array_column($mise['distinctions'], 'cle'))],
        ])->validate();

        return $this->dansAnnee($inscription->annee_scolaire_id, function () use ($auteur, $inscription, $periode, $valeurs, $distinctions): SuiviScolaire {
            $actuelle = Inscription::query()->lockForUpdate()->findOrFail($inscription->id);

            if ($actuelle->statut !== StatutInscription::Validee) {
                $this->refuser('eleve', 'L’inscription de cet élève n’est pas validée.');
            }

            if ($periode->annee_scolaire_id !== $actuelle->annee_scolaire_id || $periode->date_debut->isAfter(today())) {
                $this->refuser('periode', 'Choisissez une période commencée de cette année.');
            }

            $cle = ['inscription_id' => $actuelle->id, 'periode_id' => $periode->id];
            $suivi = SuiviScolaire::query()->where($cle)->first() ?? new SuiviScolaire([...$cle, 'annee_scolaire_id' => $actuelle->annee_scolaire_id]);
            $donnees = ['valeurs' => array_filter($valeurs, filled(...)), 'distinctions' => $distinctions];

            if ($suivi->valeurs !== $donnees['valeurs'] || $suivi->distinctions !== $donnees['distinctions']) {
                $this->enregistrer($auteur, $suivi, [...$donnees, 'auteur_id' => $auteur->id], 'notes.suivre');
            }

            return $suivi;
        });
    }
}
