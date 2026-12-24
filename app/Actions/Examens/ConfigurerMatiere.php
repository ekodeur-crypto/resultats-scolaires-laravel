<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ConstruitExamen;
use App\Models\ClasseAnnuelle;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\ExamenMatiere;
use App\Models\Matiere;
use App\Models\User;
use App\Support\Pedagogie\ProgrammeClasse;
use Illuminate\Support\Facades\Validator;

/** Règle une matière d’une classe pour cet examen seulement : coefficient, obligatoire, retenue ou non (F-PED-005, RB-PED-002, RB-PED-003). */
final class ConfigurerMatiere
{
    use ConstruitExamen;

    /** @param  array{coefficient?: string, obligatoire?: bool, active?: bool}  $donnees */
    public function executer(User $auteur, Examen $examen, ClasseAnnuelle $classe, Matiere $matiere, array $donnees, ?string $motif = null): ExamenMatiere
    {
        $valides = Validator::make($donnees, [
            'coefficient' => ['sometimes', 'required', ...self::DECIMAL],
            'obligatoire' => ['sometimes', 'boolean'],
            'active' => ['sometimes', 'boolean'],
        ], ['coefficient.not_regex' => 'Un coefficient est supérieur à zéro.'])->validate();

        return $this->modifierExamen($auteur, $examen, 'examens.modifier', $motif, function (Examen $actuel) use ($auteur, $classe, $matiere, $valides, $motif): ExamenMatiere {
            if (! $actuel->classes()->where(['classe_annuelle_id' => $classe->id, 'active' => true])->exists()) {
                $this->refuser('classe', 'Cette classe ne fait pas partie de l’examen.');
            }

            $cle = ['examen_id' => $actuel->id, 'classe_annuelle_id' => $classe->id, 'matiere_id' => $matiere->id];
            $ligne = ExamenMatiere::query()->where($cle)->first();

            if ($ligne === null) {
                $enseignee = ProgrammeClasse::matieres($classe)->firstWhere('matiere_id', $matiere->id)
                    ?? $this->refuser('matiere', "{$matiere->libelle} n’est pas enseignée en {$classe->libelle}.");
                $ligne = new ExamenMatiere([...$cle, 'coefficient' => ProgrammeClasse::coefficient($classe, $matiere, $actuel->date_debut), 'obligatoire' => $enseignee->obligatoire, 'active' => true]);
            }

            $this->changer($auteur, $ligne, self::decimales($valides, 'coefficient'), 'examens.modifier', $motif, ['coefficient', 'obligatoire', 'active']);

            // Une matière retirée n'a plus d'épreuve dans cette classe.
            if (! $ligne->active) {
                foreach (EpreuveClasse::query()->where($cle)->where('active', true)->get() as $epreuve) {
                    $this->changer($auteur, $epreuve, ['active' => false], 'examens.modifier', $motif, ['active']);
                }
            }

            return $ligne;
        });
    }
}
