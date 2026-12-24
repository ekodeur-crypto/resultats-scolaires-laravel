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
     * @param  bool  $bloque  une donnée manque dans une matière qui compte
     */
    private function __construct(public ?BigRational $moyenne, public array $matieres, public bool $bloque) {}

    /**
     * @param  array<int|string, MatiereEvaluee>  $matieres  par identifiant de matière
     * @param  ?array<string, string>  $poidsNatures  poids de la moyenne de classe et de la composition ; null : pas de séparation
     */
    public static function calculer(array $matieres, MethodeMoyenne $methodeMatiere, MethodeGenerale $methodeGenerale, ?array $poidsNatures = null): self
    {
        [$resultats, $generale, $bloque] = [[], [], false];

        foreach ($matieres as $id => $matiere) {
            [$notes, $retenues, $blocages, $parNature] = [[], [], [], []];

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
                    $parNature[$examen->nature->value][] = [$note, BigRational::of(self::poids($methodeMatiere, $examen->coefficient))];
                }
            }

            foreach ($parNature as $nature => $siennes) {
                array_push($notes, ...($poidsNatures === null ? $siennes : self::ramener($siennes, $poidsNatures[$nature])));
            }

            $moyenne = $blocages === [] ? Moyenne::ponderee($notes) : null;
            $resultats[$id] = new ResultatMatiere($moyenne, $retenues, $blocages, $blocages === [] ? array_map(Moyenne::ponderee(...), $parNature) : []);

            // Coefficient 0 : la matière a sa moyenne, mais ne compte pas dans la générale et ne la bloque pas (décision 0017).
            if (BigRational::of($matiere->coefficient)->isZero()) {
                continue;
            }

            $bloque = $bloque || $blocages !== [];

            if ($moyenne === null) {
                continue;
            }

            if ($methodeGenerale === MethodeGenerale::ParMatiere) {
                $generale[] = [$moyenne, $matiere->coefficient];
            } else {
                foreach ($notes as [$note, $poids]) {
                    $generale[] = [$note, $poids->multipliedBy($matiere->coefficient)];
                }
            }
        }

        return new self($bloque ? null : Moyenne::ponderee($generale), $resultats, $bloque);
    }

    /** @return list<string> */
    public function blocages(): array
    {
        return array_merge(...array_values(array_map(fn (ResultatMatiere $m): array => $m->blocages, $this->matieres)));
    }

    /**
     * Les notes d'une même nature pèsent ensemble le poids de cette nature : cinq devoirs ne pèsent pas plus qu'un seul.
     *
     * @param  list<array{BigRational, BigRational}>  $notes
     * @return list<array{BigRational, BigRational}>
     */
    private static function ramener(array $notes, string $poids): array
    {
        $total = array_reduce($notes, fn (BigRational $somme, array $n): BigRational => $somme->plus($n[1]), BigRational::zero());

        return array_map(fn (array $n): array => [$n[0], $n[1]->multipliedBy($poids)->dividedBy($total)], $notes);
    }

    /** Moyenne simple : toutes les notes ont le même poids (RB-CAL-002). */
    private static function poids(MethodeMoyenne $methode, string $poids): string
    {
        return $methode === MethodeMoyenne::Simple ? '1' : $poids;
    }
}
