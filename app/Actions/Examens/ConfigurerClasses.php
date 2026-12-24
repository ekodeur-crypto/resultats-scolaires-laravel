<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ConstruitExamen;
use App\Enums\StatutExamen;
use App\Enums\StatutParticipation;
use App\Models\ClasseAnnuelle;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\ExamenClasse;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Examens\Participants;

/** Choisit les classes d’un examen. Une classe retirée garde ses lignes ; ses élèves sont retirés de l’examen (F-EXA-002, F-EXA-004). */
final class ConfigurerClasses
{
    use ConstruitExamen;

    /** @param  list<int>  $classes  toutes les classes voulues */
    public function executer(User $auteur, Examen $examen, array $classes, ?string $motif = null): Examen
    {
        return $this->modifierExamen($auteur, $examen, 'examens.modifier', $motif, function (Examen $actuel) use ($auteur, $classes, $motif): Examen {
            if ($classes === []) {
                $this->refuser('classes', 'Choisissez au moins une classe.');
            }

            $actives = $actuel->classes()->where('active', true)->get()->keyBy('classe_annuelle_id');
            $matieres = $actuel->matieres()->where('active', true)->distinct()->pluck('matiere_id')->all();

            foreach (array_diff($classes, $actives->keys()->all()) as $id) {
                $classe = ClasseAnnuelle::query()->find($id) ?? $this->refuser('classes', 'Cette classe n’existe pas.');
                Autorisation::exiger($auteur, 'examens.modifier', $classe);
                $this->ajouterClasse($auteur, $actuel, $classe, $matieres, 'examens.modifier', $motif);
            }

            foreach ($actives->whereNotIn('classe_annuelle_id', $classes) as $classe) {
                $this->retirer($auteur, $classe, $motif);
            }

            if ($actuel->statut === StatutExamen::Ouvert) {
                Participants::synchroniser($actuel);
            }

            return $actuel;
        });
    }

    private function retirer(User $auteur, ExamenClasse $classe, ?string $motif): void
    {
        $this->changer($auteur, $classe, ['active' => false], 'examens.modifier', $motif, ['active']);
        $cle = $classe->only(['examen_id', 'classe_annuelle_id']);

        foreach (EpreuveClasse::query()->where($cle)->where('active', true)->get() as $ligne) {
            $this->changer($auteur, $ligne, ['active' => false], 'examens.modifier', $motif, ['active']);
        }

        foreach ($classe->examen->participations()->where('classe_annuelle_id', $classe->classe_annuelle_id)->where('statut', StatutParticipation::Active)->get() as $participation) {
            $this->enregistrer($auteur, $participation, ['statut' => StatutParticipation::Retiree, 'motif' => Participants::RETRAIT], 'examens.modifier', $motif);
        }
    }
}
