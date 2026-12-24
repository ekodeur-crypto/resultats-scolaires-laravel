<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ModifieExamen;
use App\Enums\OrigineParticipation;
use App\Enums\StatutExamen;
use App\Enums\StatutInscription;
use App\Enums\StatutParticipation;
use App\Models\Examen;
use App\Models\Inscription;
use App\Models\Participation;
use App\Models\User;
use App\Support\Examens\Participants;

/** Ajoute un élève à l’examen sur autorisation, même sans inscription validée, avec un motif (F-EXA-004, RB-EXA-004). */
final class AjouterParticipant
{
    use ModifieExamen;

    public function executer(User $auteur, Examen $examen, Inscription $inscription, string $motif): Participation
    {
        $inscription->refresh();

        if ($inscription->annee_scolaire_id !== $examen->annee_scolaire_id || $inscription->classe_annuelle_id === null) {
            $this->refuser('eleve', 'Cet élève n’a pas de classe dans cette année.');
        }

        $this->exigerClasse($auteur, 'examens.definir_participants', $examen->id, $inscription->classe_annuelle_id);

        return $this->dansExamen($examen, function (Examen $actuel) use ($auteur, $inscription, $motif): Participation {
            if (blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif.');
            }

            if ($inscription->statut === StatutInscription::Annulee) {
                $this->refuser('eleve', 'L’inscription de cet élève est annulée.');
            }

            $participation = $actuel->participations()->where('inscription_id', $inscription->id)->first();

            if ($participation?->statut === StatutParticipation::Active) {
                $this->refuser('eleve', 'Cet élève participe déjà à l’examen.');
            }

            // Déjà venu puis retiré : la même ligne reprend, avec la classe de l'époque.
            $participation ??= new Participation([
                'examen_id' => $actuel->id,
                'inscription_id' => $inscription->id,
                'annee_scolaire_id' => $actuel->annee_scolaire_id,
                'classe_annuelle_id' => $inscription->classe_annuelle_id,
            ]);
            $this->enregistrer($auteur, $participation, [
                'origine' => OrigineParticipation::AjoutAutorise, 'statut' => StatutParticipation::Active, 'motif' => $motif,
            ], 'examens.definir_participants', $motif);

            if ($actuel->statut === StatutExamen::Ouvert) {
                Participants::preparerPresences($actuel);
            }

            $this->tracer($auteur, $actuel, 'examens.definir_participants', $actuel->statut, $motif, ['ajoute' => $participation->id]);

            return $participation;
        });
    }
}
