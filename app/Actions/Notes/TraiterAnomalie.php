<?php

namespace App\Actions\Notes;

use App\Actions\Concerns\ModifieFeuille;
use App\Models\AnomalieNote;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Répond à une anomalie signalée. Le signalement reste (F-NOT-006). */
final class TraiterAnomalie
{
    use ModifieFeuille;

    public function executer(User $auteur, AnomalieNote $anomalie, string $reponse): AnomalieNote
    {
        Autorisation::exiger($auteur, 'notes.controler', $anomalie->epreuveClasse);
        Validator::make(['reponse' => $reponse], ['reponse' => ['required', 'string', 'max:1000']])->validate();

        return $this->dansFeuille($anomalie->epreuveClasse, function () use ($auteur, $anomalie, $reponse): AnomalieNote {
            $actuelle = AnomalieNote::query()->lockForUpdate()->findOrFail($anomalie->id);

            if ($actuelle->traitee_le !== null) {
                $this->refuser('anomalie', 'Cette anomalie est déjà traitée.');
            }

            $this->enregistrer($auteur, $actuelle, ['reponse' => $reponse, 'traitee_le' => now(), 'traitee_par_id' => $auteur->id], 'notes.traiter_anomalie');

            return $actuelle;
        }, memeClos: true);
    }
}
