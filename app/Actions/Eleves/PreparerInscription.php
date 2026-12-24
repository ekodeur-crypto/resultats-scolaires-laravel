<?php

namespace App\Actions\Eleves;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutClasse;
use App\Enums\StatutInscription;
use App\Enums\TypeInscription;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Prépare l'inscription d'un élève dans une classe, pour une année (F-ELE-003, F-ELE-007, RB-ELE-003, RB-ELE-008,
 * REC-006). Elle n'est définitive qu'une fois validée (RB-ELE-004). Le passage et le redoublement demandent une
 * décision validée (RB-ELE-005) : lot 7. La réinscription d'un ancien élève (F-ELE-009) : version 1.1.
 */
final class PreparerInscription
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array{type?: string, date_effet?: ?string, decision_administrative?: ?string}  $donnees  date en AAAA-MM-JJ */
    public function executer(User $auteur, Eleve $eleve, ClasseAnnuelle $classe, array $donnees = []): Inscription
    {
        // Un nouvel élève n'est encore dans aucun périmètre : le droit se vérifie sur la classe.
        Autorisation::exiger($auteur, 'eleves.creer', $classe);

        return $this->dansAnnee($classe->annee_scolaire_id, function (AnneeScolaire $annee) use ($auteur, $eleve, $classe, $donnees): Inscription {
            $valides = Validator::make($donnees + ['type' => TypeInscription::PremiereInscription->value], [
                'type' => ['required', Rule::in([TypeInscription::PremiereInscription->value, TypeInscription::AdmissionEnCours->value])],
                'date_effet' => ['nullable', 'required_if:type,'.TypeInscription::AdmissionEnCours->value, 'date_format:Y-m-d',
                    'after_or_equal:'.$annee->date_debut->toDateString(), 'before_or_equal:'.$annee->date_fin->toDateString()],
                'decision_administrative' => ['nullable', 'string', 'max:1000'],
            ])->validate();

            if (ClasseAnnuelle::query()->findOrFail($classe->id)->statut !== StatutClasse::Ouverte) {
                $this->refuser('classe', 'Cette classe est fermée.');
            }

            $dossier = Eleve::query()->lockForUpdate()->findOrFail($eleve->id);

            if ($dossier->fusionne_dans_id !== null) {
                $this->refuser('eleve', 'Ce dossier a été fusionné avec un autre.');
            }

            $existantes = $dossier->inscriptions()->where('statut', '!=', StatutInscription::Annulee);

            if ((clone $existantes)->where('annee_scolaire_id', $annee->id)->exists()) {
                $this->refuser('eleve', 'Cet élève a déjà une inscription pour cette année.');
            }

            if ($existantes->exists()) {
                $this->refuser('eleve', 'Cet élève a déjà été inscrit une autre année : son passage, son redoublement ou sa réinscription demande une décision.');
            }

            $inscription = new Inscription(['eleve_id' => $dossier->id, 'annee_scolaire_id' => $annee->id]);
            $this->enregistrer($auteur, $inscription, [
                'classe_annuelle_id' => $classe->id,
                'type' => $valides['type'],
                'statut' => StatutInscription::EnPreparation,
                'date_inscription' => today()->toDateString(),
                'date_effet' => $valides['date_effet'] ?? $annee->date_debut->toDateString(),
                'decision_administrative' => $valides['decision_administrative'] ?? null,
            ], 'inscriptions.preparer');

            return $inscription;
        });
    }
}
