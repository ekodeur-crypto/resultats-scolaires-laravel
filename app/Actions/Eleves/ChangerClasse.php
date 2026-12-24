<?php

namespace App\Actions\Eleves;

use App\Actions\Concerns\PlaceDansUneClasse;
use App\Enums\ModeChangement;
use App\Enums\StatutChangement;
use App\Models\ChangementClasse;
use App\Models\ClasseAnnuelle;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Change un élève de classe directement ; l'ancienne classe reste dans l'historique (F-ELE-006, RB-ELE-007, REC-007). */
final class ChangerClasse
{
    use PlaceDansUneClasse;

    /** @param  array{date_effet: string, motif: string}  $donnees  date en AAAA-MM-JJ, aujourd'hui au plus tard */
    public function executer(User $auteur, Inscription $inscription, ClasseAnnuelle $nouvelle, array $donnees): ChangementClasse
    {
        Autorisation::exiger($auteur, 'eleves.changer_classe', $inscription);
        Autorisation::exiger($auteur, 'eleves.changer_classe', $nouvelle);

        $valides = Validator::make($donnees, [
            'date_effet' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'motif' => ['required', 'string', 'max:1000'],
        ])->validate();

        return $this->dansAnnee($inscription->annee_scolaire_id, function () use ($auteur, $inscription, $nouvelle, $valides): ChangementClasse {
            $actuelle = Inscription::query()->lockForUpdate()->findOrFail($inscription->id);
            $this->refuserSiDemande($actuelle);
            $this->controlerChangement($actuelle, $nouvelle, $valides['date_effet']);
            $this->exigerPlace($nouvelle->id);

            $changement = new ChangementClasse([
                'inscription_id' => $actuelle->id,
                'ancienne_id' => $actuelle->classe_annuelle_id,
                'nouvelle_id' => $nouvelle->id,
                'mode' => ModeChangement::Direct,
            ]);
            $this->enregistrer($auteur, $changement, [...$valides, 'statut' => StatutChangement::Validee, 'traite_le' => now()], 'eleves.changer_classe', $valides['motif']);
            $this->enregistrer($auteur, $actuelle, ['classe_annuelle_id' => $nouvelle->id], 'eleves.changer_classe', $valides['motif']);

            return $changement;
        });
    }
}
