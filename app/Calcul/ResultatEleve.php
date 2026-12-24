<?php

namespace App\Calcul;

use App\Enums\MethodeGenerale;
use App\Enums\MethodeMoyenne;
use Brick\Math\BigRational;

/** Moyennes d'un élève pour un examen ou une période (F-CAL-002, F-CAL-003, RB-CAL-004 à 007, REC-015). */
final readonly class ResultatEleve
{
    /**
     * @param  ?BigRational  $moyenne  moyenne générale ; null : une matière est bloquée, ou aucune note à compter
     * @param  array<int|string, ResultatMatiere>  $matieres
     */
    private function __construct(public ?BigRational $moyenne, public array $matieres) {}

    /** @param  array<int|string, MatiereEvaluee>  $matieres  par identifiant de matière */
    public static function calculer(array $matieres, MethodeMoyenne $methodeMatiere, MethodeGenerale $methodeGenerale): self
    {
        [$resultats, $generale, $bloque] = [[], [], false];

        foreach ($matieres as $id => $matiere) {
            [$notes, $retenues, $blocages] = [[], [], []];

            foreach ($matiere->examens as $examen) {
                $siennes = array_map(fn (Evaluation $e): NoteRetenue => NoteRetenue::pour($e, $examen->regles), $examen->evaluations);
                $retenues[] = $siennes;
                array_push($blocages, ...array_values(array_filter(array_map(fn (NoteRetenue $r): ?string => $r->blocage, $siennes))));
                $ponderees = [];

                foreach ($siennes as $rang => $retenue) {
                    if ($retenue->note !== null) {
                        $ponderees[] = [$retenue->note, self::poids($methodeMatiere, $examen->evaluations[$rang]->poids)];
                    }
                }

                // D'abord la note de l'examen : une composition de trois épreuves ne pèse pas trois devoirs (décision 0010, E1).
                $note = Moyenne::ponderee($ponderees);

                if ($note !== null) {
                    $notes[] = [$note, self::poids($methodeMatiere, $examen->coefficient)];
                }
            }

            $moyenne = $blocages === [] ? Moyenne::ponderee($notes) : null;
            $resultats[$id] = new ResultatMatiere($moyenne, $retenues, $blocages);
            $bloque = $bloque || $blocages !== [];

            if ($moyenne === null) {
                continue;
            }

            if ($methodeGenerale === MethodeGenerale::ParMatiere) {
                $generale[] = [$moyenne, $matiere->coefficient];
            } else {
                foreach ($notes as [$note, $poids]) {
                    $generale[] = [$note, BigRational::of($poids)->multipliedBy($matiere->coefficient)];
                }
            }
        }

        return new self($bloque ? null : Moyenne::ponderee($generale), $resultats);
    }

    /** @return list<string> */
    public function blocages(): array
    {
        return array_merge(...array_values(array_map(fn (ResultatMatiere $m): array => $m->blocages, $this->matieres)));
    }

    /** Moyenne simple : toutes les notes ont le même poids (RB-CAL-002). */
    private static function poids(MethodeMoyenne $methode, string $poids): string
    {
        return $methode === MethodeMoyenne::Simple ? '1' : $poids;
    }
}
