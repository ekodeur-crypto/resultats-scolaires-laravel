<?php

namespace App\Actions\Eleves;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutChangement;
use App\Enums\StatutInscription;
use App\Models\ChangementClasse;
use App\Models\Depart;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/**
 * Enregistre le départ d'un élève et termine son inscription (F-ELE-008, RB-ELE-009). Le dossier, les notes et le
 * compte restent ; le compte se désactive à part, avec ChangerStatutCompte.
 */
final class EnregistrerDepart
{
    use EnregistreAvecAudit, ModifieAnnee;

    /** @param  array{date: string, motif: string, situation_administrative?: ?string}  $donnees  date en AAAA-MM-JJ, aujourd'hui au plus tard */
    public function executer(User $auteur, Inscription $inscription, array $donnees): Depart
    {
        Autorisation::exiger($auteur, 'eleves.enregistrer_depart', $inscription);

        $valides = Validator::make($donnees, [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.$inscription->date_effet->toDateString()],
            'motif' => ['required', 'string', 'max:1000'],
            'situation_administrative' => ['nullable', 'string', 'max:200'],
        ])->validate();

        return $this->dansAnnee($inscription->annee_scolaire_id, function () use ($auteur, $inscription, $valides): Depart {
            $actuelle = Inscription::query()->lockForUpdate()->findOrFail($inscription->id);

            if ($actuelle->statut !== StatutInscription::Validee) {
                $this->refuser('inscription', 'Seul un élève dont l’inscription est validée peut partir.');
            }

            $actuelle->changementsClasse()->where('statut', StatutChangement::Demande)->get()
                ->each(fn (ChangementClasse $demande) => $this->enregistrer($auteur, $demande,
                    ['statut' => StatutChangement::Annulee, 'traite_le' => now()], 'eleves.annuler_demande', 'Départ de l’élève'));

            $depart = new Depart(['inscription_id' => $actuelle->id]);
            $this->enregistrer($auteur, $depart, $valides, 'eleves.enregistrer_depart', $valides['motif']);
            $this->enregistrer($auteur, $actuelle, ['statut' => StatutInscription::Terminee], 'eleves.enregistrer_depart', $valides['motif']);

            return $depart;
        });
    }
}
