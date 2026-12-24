<?php

namespace App\Actions\Notes;

use App\Actions\Concerns\CorrigeNote;
use App\Models\CorrectionNote;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Publication\NotePubliee;

/** Corrige une note verrouillée, même après la clôture de l'examen. La feuille reste verrouillée (F-NOT-008, RB-NOT-010, RB-NOT-011). */
final class CorrigerNote
{
    use CorrigeNote;

    public function executer(User $auteur, ParticipationEpreuve $presence, string $valeur, string $motif): CorrectionNote
    {
        Autorisation::exiger($auteur, 'notes.corriger', $presence->epreuveClasse);

        // Sous le verrou de l'année, que prend aussi la publication : elle ne peut pas passer entre le contrôle et l'écriture.
        return $this->dansAnnee($presence->epreuveClasse->examen->annee_scolaire_id, function () use ($auteur, $presence, $valeur, $motif): CorrectionNote {
            if (NotePubliee::existe($presence)) {
                $this->refuser('note', 'Cette note est publiée : faites une demande de correction.');
            }

            return $this->corriger($auteur, $presence, $valeur, $motif);
        });
    }
}
