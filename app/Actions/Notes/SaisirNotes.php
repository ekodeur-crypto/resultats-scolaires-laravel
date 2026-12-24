<?php

namespace App\Actions\Notes;

use App\Actions\Concerns\ModifieFeuille;
use App\Enums\EtatSaisie;
use App\Enums\StatutNote;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\Note;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Notes\ControleNotes;
use App\Support\Notes\ValeurNote;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Saisit ou modifie les notes d'une feuille avant sa soumission (F-NOT-001, F-NOT-002, RB-NOT-007, RB-NOT-008, REC-012). */
final class SaisirNotes
{
    use ModifieFeuille;

    /**
     * Tout est enregistré, ou rien. Une valeur vide laisse ou remet la note manquante, jamais à zéro (RB-NOT-004).
     *
     * @param  array<int, ?string>  $notes  par identifiant de participation, virgule ou point ; les élèves absents de la liste ne changent pas
     */
    public function executer(User $auteur, EpreuveClasse $feuille, array $notes): void
    {
        $valides = Validator::make(['notes' => $notes], [
            'notes' => ['required', 'array'],
            'notes.*' => ['nullable', 'string', 'max:10'],
        ])->validate()['notes'];

        if (! Autorisation::peut($auteur->fresh(), 'notes.modifier', $feuille)) {
            Autorisation::exiger($auteur, 'notes.saisir', $feuille);
        }

        $this->dansFeuille($feuille, function (EpreuveClasse $actuelle, Examen $examen) use ($auteur, $valides): void {
            if ($actuelle->statut_saisie !== EtatSaisie::EnSaisie) {
                $this->refuser('feuille', "Cette feuille est {$this->etat($actuelle)} : ses notes ne se modifient plus ici.");
            }

            $lignes = ControleNotes::attendues($actuelle->presences())->whereIn('participation_id', array_keys($valides))
                ->with('note')->lockForUpdate()->get();

            if ($lignes->count() !== count($valides)) {
                $this->refuser('notes', 'Un élève de la liste ne passe pas cette épreuve.');
            }

            $erreurs = [];

            foreach ($lignes as $ligne) {
                $saisie = $valides[$ligne->participation_id];
                $lue = blank($saisie) ? null : ValeurNote::lire($saisie, $actuelle->epreuve, $examen->note_hors_bareme);
                $erreur = match (true) {
                    $lue === null => null,
                    $ligne->statut !== null && ! $ligne->statut->accepteUneNote() => "Pas de note : {$ligne->statut->libelle()}.",
                    default => $lue->erreur,
                };

                if ($erreur !== null) {
                    $erreurs["notes.{$ligne->participation_id}"] = $erreur;
                } else {
                    $this->noter($auteur, $actuelle, $ligne, $lue);
                }
            }

            if ($erreurs !== []) {
                throw ValidationException::withMessages($erreurs);
            }
        });
    }

    private function noter(User $auteur, EpreuveClasse $feuille, ParticipationEpreuve $ligne, ?ValeurNote $lue): void
    {
        $note = $ligne->note;

        if ($note?->valeur === $lue?->valeur) {
            return;
        }

        $permission = $note === null ? 'notes.saisir' : 'notes.modifier';
        Autorisation::exiger($auteur, $permission, $feuille);

        if ($ligne->statut === null) {
            // Une note prouve la présence ; relever une absence reste un droit à part (décision 0011, N3).
            $this->enregistrer($auteur, $ligne, ['statut' => StatutNote::Present], $permission);
        }

        $this->enregistrer($auteur, $note ?? new Note(['participation_epreuve_id' => $ligne->id]), [
            'valeur' => $lue?->valeur,
            'hors_bareme' => $lue !== null && $lue->horsBareme,
            'auteur_id' => $auteur->id,
            'saisie_le' => now(),
        ], $permission);
    }

    private function etat(EpreuveClasse $feuille): string
    {
        return mb_strtolower($feuille->statut_saisie->libelle());
    }
}
