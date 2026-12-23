<?php

namespace App\Actions\Notes;

use App\Actions\Concerns\ModifieFeuille;
use App\Models\AnomalieNote;
use App\Models\EpreuveClasse;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Signale une anomalie sur une feuille, ou sur un de ses élèves, sans changer aucune note (F-NOT-006, RB-NOT-009). */
final class SignalerAnomalie
{
    use ModifieFeuille;

    public function executer(User $auteur, EpreuveClasse $feuille, string $description, ?ParticipationEpreuve $presence = null): AnomalieNote
    {
        Autorisation::exiger($auteur, 'notes.signaler_anomalie', $feuille);
        Validator::make(['description' => $description], ['description' => ['required', 'string', 'max:1000']])->validate();

        return $this->dansFeuille($feuille, function (EpreuveClasse $actuelle) use ($auteur, $description, $presence): AnomalieNote {
            if ($presence !== null && $presence->epreuve_classe_id !== $actuelle->id) {
                $this->refuser('eleve', 'Cet élève n’est pas dans cette feuille.');
            }

            $anomalie = new AnomalieNote(['epreuve_classe_id' => $actuelle->id, 'participation_epreuve_id' => $presence?->id, 'signalee_par_id' => $auteur->id]);
            $this->enregistrer($auteur, $anomalie, ['description' => $description], 'notes.signaler_anomalie');

            return $anomalie;
        }, memeClos: true);
    }
}
