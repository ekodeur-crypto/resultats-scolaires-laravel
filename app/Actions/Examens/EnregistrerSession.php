<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ConstruitExamen;
use App\Models\Examen;
use App\Models\SessionExamen;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

/** Crée, modifie ou retire une session. Ses épreuves suivent sa date (F-EXA-003, REC-011). */
final class EnregistrerSession
{
    use ConstruitExamen;

    /** @param  array{libelle: string, date: string, heure_debut?: ?string, heure_fin?: ?string, active?: bool}  $donnees  date en AAAA-MM-JJ, heures en HH:MM */
    public function executer(User $auteur, Examen $examen, array $donnees, ?SessionExamen $session = null, ?string $motif = null): SessionExamen
    {
        $valides = Validator::make($donnees, [
            'libelle' => ['required', 'string', 'max:120'],
            'date' => ['required', 'date_format:Y-m-d'],
            'heure_debut' => ['nullable', 'date_format:H:i'],
            'heure_fin' => ['nullable', 'date_format:H:i', 'after:heure_debut'],
            'active' => ['sometimes', 'boolean'],
        ])->validate();

        return $this->modifierExamen($auteur, $examen, 'examens.configurer_sessions', $motif, function (Examen $actuel) use ($auteur, $session, $valides, $motif): SessionExamen {
            $ligne = $session === null
                ? new SessionExamen(['examen_id' => $actuel->id, 'active' => true])
                : SessionExamen::query()->where('examen_id', $actuel->id)->findOrFail($session->id);

            if ($valides['date'] < $actuel->date_debut->toDateString() || $valides['date'] > $actuel->date_fin->toDateString()) {
                $this->refuser('date', 'Cette date sort de l’examen.');
            }

            $epreuves = $ligne->exists ? $ligne->epreuves()->where('active', true)->get() : collect();

            if (($valides['active'] ?? true) === false && $epreuves->isNotEmpty()) {
                $this->refuser('active', 'Déplacez d’abord les épreuves de cette session.');
            }

            foreach (['heure_debut', 'heure_fin'] as $heure) {
                $valides[$heure] = blank($valides[$heure] ?? null) ? null : "{$valides[$heure]}:00";
            }

            $this->changer($auteur, $ligne, $valides, 'examens.configurer_sessions', $motif);

            foreach ($epreuves as $epreuve) {
                $this->changer($auteur, $epreuve, ['date' => $valides['date']], 'examens.configurer_sessions', $motif);
            }

            return $ligne;
        });
    }
}
