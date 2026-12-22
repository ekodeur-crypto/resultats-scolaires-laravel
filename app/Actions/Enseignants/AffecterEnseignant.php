<?php

namespace App\Actions\Enseignants;

use App\Actions\Concerns\AffecteEnseignant;
use App\Enums\StatutAffectation;
use App\Enums\StatutClasse;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Pedagogie\ProgrammeClasse;
use Illuminate\Support\Facades\Validator;

/** Donne à un enseignant une matière dans une classe, pour une année (F-ENS-002, RB-ENS-001, RB-ENS-003). */
final class AffecterEnseignant
{
    use AffecteEnseignant;

    /** @param  array{debut?: ?string, fin?: ?string}  $donnees  dates en AAAA-MM-JJ ; sans début : celui de l'année */
    public function executer(User $auteur, Enseignant $enseignant, ClasseAnnuelle $classe, Matiere $matiere, array $donnees = []): Affectation
    {
        Autorisation::exiger($auteur, 'affectations.creer', $classe);

        return $this->dansAnnee($classe->annee_scolaire_id, function (AnneeScolaire $annee) use ($auteur, $enseignant, $classe, $matiere, $donnees): Affectation {
            $actuelle = ClasseAnnuelle::query()->findOrFail($classe->id);
            $this->exigerActif($enseignant->id);

            if ($actuelle->statut !== StatutClasse::Ouverte) {
                $this->refuser('classe', 'Cette classe est fermée.');
            }

            if (! ProgrammeClasse::matieres($actuelle)->contains('matiere_id', $matiere->id)) {
                $this->refuser('matiere', 'Cette matière n’est pas enseignée dans cette classe.');
            }

            $dates = Validator::make($donnees, self::regles($annee))->validate();
            $debut = $dates['debut'] ?? $annee->date_debut->toDateString();
            $fin = $dates['fin'] ?? null;

            if ($fin !== null && $fin < $debut) {
                $this->refuser('fin', 'La fin est avant le début.');
            }

            $affectation = new Affectation([
                'enseignant_id' => $enseignant->id,
                'annee_scolaire_id' => $annee->id,
                'classe_annuelle_id' => $actuelle->id,
                'matiere_id' => $matiere->id,
            ]);
            $this->exigerLibre($affectation, $debut, $fin);
            $this->enregistrer($auteur, $affectation, ['debut' => $debut, 'fin' => $fin, 'statut' => StatutAffectation::Active], 'affectations.creer');

            return $affectation;
        });
    }

    /** @return array<string, list<string>> */
    private static function regles(AnneeScolaire $annee): array
    {
        $date = ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$annee->date_debut->toDateString(), 'before_or_equal:'.$annee->date_fin->toDateString()];

        return ['debut' => $date, 'fin' => $date];
    }
}
