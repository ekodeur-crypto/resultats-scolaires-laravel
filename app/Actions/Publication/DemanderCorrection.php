<?php

namespace App\Actions\Publication;

use App\Actions\Concerns\ModifieFeuille;
use App\Enums\StatutDemandeCorrection;
use App\Enums\StatutNote;
use App\Models\DemandeCorrection;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Notes\ValeurNote;
use App\Support\Publication\NotePubliee;

/** Ouvre la procédure de correction d'une note publiée. Rien ne change avant la réponse (RB-PUB-007, CF-001 § 4.4). */
final class DemanderCorrection
{
    use ModifieFeuille;

    public function executer(User $auteur, ParticipationEpreuve $presence, string $valeur, string $motif): DemandeCorrection
    {
        Autorisation::exiger($auteur, 'archives.corriger', $presence->epreuveClasse);

        return $this->dansFeuille($presence->epreuveClasse, function (EpreuveClasse $feuille, Examen $examen) use ($auteur, $presence, $valeur, $motif): DemandeCorrection {
            if (blank($motif)) {
                $this->refuser('motif', 'Indiquez le motif.');
            }

            if (! NotePubliee::existe($presence)) {
                $this->refuser('note', 'Cette note n’est pas publiée : corrigez-la directement.');
            }

            $ligne = ParticipationEpreuve::query()->with('note')->findOrFail($presence->id);

            if ($ligne->statut !== StatutNote::Present) {
                $this->refuser('eleve', 'Cet élève n’était pas présent : il n’a pas de note à corriger.');
            }

            if (DemandeCorrection::query()->where(['participation_epreuve_id' => $ligne->id, 'statut' => StatutDemandeCorrection::Ouverte])->exists()) {
                $this->refuser('note', 'Une demande attend déjà une réponse pour cette note.');
            }

            $lue = ValeurNote::lire($valeur, $feuille->epreuve, $examen->note_hors_bareme);

            if ($lue->erreur !== null || $lue->valeur === $ligne->note?->valeur) {
                $this->refuser('valeur', $lue->erreur ?? 'La nouvelle valeur est la même que l’ancienne.');
            }

            $demande = new DemandeCorrection;
            $this->enregistrer($auteur, $demande, [
                'participation_epreuve_id' => $ligne->id, 'ancienne_valeur' => $ligne->note?->valeur, 'valeur_proposee' => $lue->valeur, 'motif' => $motif,
                'statut' => StatutDemandeCorrection::Ouverte, 'demandeur_id' => $auteur->id, 'demandee_le' => now(),
            ], 'archives.corriger', $motif);

            return $demande;
        }, memeClos: true);
    }
}
