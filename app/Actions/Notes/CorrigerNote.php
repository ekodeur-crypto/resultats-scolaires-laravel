<?php

namespace App\Actions\Notes;

use App\Actions\Concerns\ModifieFeuille;
use App\Enums\EtatSaisie;
use App\Enums\StatutNote;
use App\Models\CorrectionNote;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\Note;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Notes\ControleNotes;
use App\Support\Notes\ValeurNote;

/** Corrige une note verrouillée, même après la clôture de l'examen. La feuille reste verrouillée (F-NOT-008, RB-NOT-010, RB-NOT-011). */
final class CorrigerNote
{
    use ModifieFeuille;

    public function executer(User $auteur, ParticipationEpreuve $presence, string $valeur, string $motif): CorrectionNote
    {
        Autorisation::exiger($auteur, 'notes.corriger', $presence->epreuveClasse);

        return $this->dansFeuille($presence->epreuveClasse, function (EpreuveClasse $feuille, Examen $examen) use ($auteur, $presence, $valeur, $motif): CorrectionNote {
            if ($feuille->statut_saisie !== EtatSaisie::Verrouillee) {
                $this->refuser('feuille', 'Cette feuille n’est pas verrouillée : modifiez la note par la saisie.');
            }

            if (blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif.');
            }

            $ligne = ControleNotes::attendues($feuille->presences())->lockForUpdate()->find($presence->id)
                ?? $this->refuser('eleve', 'Cet élève est retiré de l’examen.');

            if ($ligne->statut !== StatutNote::Present) {
                $this->refuser('eleve', 'Cet élève n’était pas présent : il n’a pas de note à corriger.');
            }

            $lue = ValeurNote::lire($valeur, $feuille->epreuve, $examen->note_hors_bareme);
            $note = $ligne->note ?? new Note(['participation_epreuve_id' => $ligne->id]);
            [$ancienne, $ancienAuteur] = [$note->valeur, $note->auteur_id];

            if ($lue->erreur !== null || $lue->valeur === $ancienne) {
                $this->refuser('valeur', $lue->erreur ?? 'La nouvelle valeur est la même que l’ancienne.');
            }

            $this->enregistrer($auteur, $note, [
                'valeur' => $lue->valeur, 'hors_bareme' => $lue->horsBareme, 'auteur_id' => $auteur->id, 'saisie_le' => now(),
            ], 'notes.corriger', $motif);

            return CorrectionNote::query()->create([
                'note_id' => $note->id,
                'ancienne_valeur' => $ancienne,
                'nouvelle_valeur' => $lue->valeur,
                'ancien_auteur_id' => $ancienAuteur,
                'motif' => trim($motif),
                'auteur_id' => $auteur->id,
                'effectuee_le' => now(),
            ]);
        }, memeClos: true);
    }
}
