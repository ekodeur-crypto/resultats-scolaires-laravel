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

/** Enregistre une demande motivée de changement de classe ; rien ne bouge avant TraiterDemande (F-ELE-006). */
final class DemanderChangement
{
    use PlaceDansUneClasse;

    /** @param  array{date_effet: string, motif: string}  $donnees  date souhaitée, en AAAA-MM-JJ */
    public function executer(User $auteur, Inscription $inscription, ClasseAnnuelle $nouvelle, array $donnees): ChangementClasse
    {
        Autorisation::exiger($auteur, 'eleves.modifier', $inscription);

        $valides = Validator::make($donnees, [
            'date_effet' => ['required', 'date_format:Y-m-d'],
            'motif' => ['required', 'string', 'max:1000'],
        ])->validate();

        return $this->dansAnnee($inscription->annee_scolaire_id, function () use ($auteur, $inscription, $nouvelle, $valides): ChangementClasse {
            $actuelle = Inscription::query()->lockForUpdate()->findOrFail($inscription->id);
            $this->refuserSiDemande($actuelle);
            $this->controlerChangement($actuelle, $nouvelle, $valides['date_effet']);

            $demande = new ChangementClasse([
                'inscription_id' => $actuelle->id,
                'ancienne_id' => $actuelle->classe_annuelle_id,
                'nouvelle_id' => $nouvelle->id,
                'mode' => ModeChangement::SurDemande,
            ]);
            $this->enregistrer($auteur, $demande, [...$valides, 'statut' => StatutChangement::Demande], 'eleves.demander_changement', $valides['motif']);

            return $demande;
        });
    }
}
