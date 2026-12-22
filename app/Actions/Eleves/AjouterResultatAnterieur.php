<?php

namespace App\Actions\Eleves;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\NatureResultat;
use App\Enums\StatutInscription;
use App\Enums\TypeInscription;
use App\Models\Inscription;
use App\Models\ResultatAnterieur;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Ajoute un résultat d'un autre établissement, avec sa provenance et sa période (F-ELE-007, RB-ELE-008). */
final class AjouterResultatAnterieur
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array<string, mixed>  $donnees  colonnes de resultats_anterieurs ; notes en texte, jamais converties */
    public function executer(User $auteur, Inscription $inscription, array $donnees): ResultatAnterieur
    {
        Autorisation::exiger($auteur, 'eleves.modifier', $inscription);

        $valides = Validator::make($donnees, [
            'matiere_id' => ['nullable', 'integer', 'exists:matieres,id'],
            'etablissement_origine' => ['required', 'string', 'max:200'],
            'periode_origine' => ['required', 'string', 'max:120'],
            'matiere_origine' => ['required', 'string', 'max:120'],
            'nature' => ['required', Rule::enum(NatureResultat::class)],
            'valeur' => ['nullable', 'string', 'regex:/^\d{1,3}([.,]\d{1,3})?$/D'],
            'note_maximale' => ['bail', 'required', 'string', 'regex:/^\d{1,3}([.,]\d{1,2})?$/D', 'not_regex:/^0+([.,]0+)?$/D'],
        ])->validate();

        $valeur = blank($valides['valeur'] ?? null) ? null : str_replace(',', '.', $valides['valeur']);
        $maximum = str_replace(',', '.', $valides['note_maximale']);

        if ($valeur !== null && self::milliemes($valeur) > self::milliemes($maximum)) {
            $this->refuser('valeur', 'Cette valeur dépasse la note maximale.');
        }

        return $this->dansAnnee($inscription->annee_scolaire_id, function () use ($auteur, $inscription, $valides, $valeur, $maximum): ResultatAnterieur {
            $actuelle = Inscription::query()->findOrFail($inscription->id);

            if ($actuelle->type !== TypeInscription::AdmissionEnCours || $actuelle->statut === StatutInscription::Annulee) {
                $this->refuser('inscription', 'Ces résultats concernent un élève admis en cours d’année.');
            }

            $resultat = new ResultatAnterieur(['inscription_id' => $actuelle->id]);
            $this->enregistrer($auteur, $resultat, [...$valides, 'valeur' => $valeur, 'note_maximale' => $maximum], 'eleves.ajouter_resultat_anterieur');

            return $resultat;
        });
    }

    /** Comparaison exacte, sans float (règles § 4). */
    private static function milliemes(string $valeur): int
    {
        [$entiere, $decimales] = [...explode('.', $valeur), ''];

        return (int) $entiere * 1000 + (int) str_pad($decimales, 3, '0');
    }
}
