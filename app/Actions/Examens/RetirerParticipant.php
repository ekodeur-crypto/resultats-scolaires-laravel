<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ModifieExamen;
use App\Enums\StatutParticipation;
use App\Models\Examen;
use App\Models\Participation;
use App\Models\User;

/** Retire un élève de l’examen avec un motif ; la ligne et ses présences restent (F-EXA-004). */
final class RetirerParticipant
{
    use ModifieExamen;

    public function executer(User $auteur, Participation $participation, string $motif): Participation
    {
        $this->exigerClasse($auteur, 'examens.definir_participants', $participation->examen_id, $participation->classe_annuelle_id);

        return $this->dansExamen($participation->examen, function (Examen $actuel) use ($auteur, $participation, $motif): Participation {
            if (blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif.');
            }

            $ligne = Participation::query()->findOrFail($participation->id);

            if ($ligne->statut !== StatutParticipation::Active) {
                $this->refuser('eleve', 'Cet élève est déjà retiré de l’examen.');
            }

            $this->enregistrer($auteur, $ligne, ['statut' => StatutParticipation::Retiree, 'motif' => $motif], 'examens.definir_participants', $motif);
            $this->tracer($auteur, $actuel, 'examens.definir_participants', $actuel->statut, $motif, ['retire' => $ligne->id]);

            return $ligne;
        });
    }
}
