<?php

namespace App\Calcul;

use App\Enums\RegleRattrapage;
use App\Enums\RegleStatut;
use App\Enums\StatutNote;
use Brick\Math\BigRational;
use InvalidArgumentException;

/**
 * Note qui compte pour une épreuve, sur la base commune et en valeur exacte (F-CAL-001, F-CAL-004, RB-CAL-007).
 * Sans note ni blocage, l'épreuve est exclue du calcul. Une note manquante bloque : elle n'est jamais un zéro (RB-NOT-004).
 */
final readonly class NoteRetenue
{
    /** @param  int  $tentative  0 : épreuve initiale ; 1 : premier rattrapage… */
    private function __construct(public ?BigRational $note, public ?string $blocage, public int $tentative) {}

    public static function pour(Evaluation $evaluation, ReglesNotes $regles): self
    {
        if ($evaluation->rattrapages === []) {
            return self::lire($evaluation->initiale, $regles, 0);
        }

        if ($regles->rattrapage === null) {
            throw new InvalidArgumentException('Un rattrapage demande une règle pour choisir la note retenue.');
        }

        $tentatives = array_map(fn (Tentative $t, int $rang): self => self::lire($t, $regles, $rang), [$evaluation->initiale, ...$evaluation->rattrapages], range(0, count($evaluation->rattrapages)));
        $derniere = $tentatives[array_key_last($tentatives)];

        foreach (array_slice($tentatives, 1) as $rattrapage) {
            if ($rattrapage->blocage !== null) {
                return $rattrapage;
            }
        }

        // Tentatives où l'élève a composé ; une absence n'est pas une note.
        $composees = array_values(array_filter($tentatives,
            fn (self $r): bool => [$evaluation->initiale, ...$evaluation->rattrapages][$r->tentative]->statut === StatutNote::Present));

        if ($composees === [] || $regles->rattrapage === RegleRattrapage::Remplacement) {
            return $derniere;
        }

        if ($regles->rattrapage === RegleRattrapage::DerniereNote) {
            return $composees[array_key_last($composees)];
        }

        return array_reduce($composees, fn (?self $meilleure, self $r): self => match (true) {
            $meilleure === null => $r,
            $meilleure->blocage !== null => $meilleure,
            default => $r->note->isGreaterThan($meilleure->note) ? $r : $meilleure,
        });
    }

    private static function lire(Tentative $tentative, ReglesNotes $regles, int $rang): self
    {
        $regle = match ($tentative->statut) {
            null => 'Présence non relevée',
            StatutNote::Present => $tentative->valeur === null
                ? 'Note manquante'
                : BigRational::of($tentative->valeur)->multipliedBy($regles->baseCommune)->dividedBy($tentative->noteMaximale),
            StatutNote::RattrapagePrevu => 'Rattrapage attendu',
            StatutNote::AbsenceJustifiee => $regles->absenceJustifiee,
            StatutNote::AbsenceInjustifiee => $regles->absenceInjustifiee,
            StatutNote::Dispense => $regles->dispense,
            StatutNote::NonEvalue => $regles->nonEvalue,
        };

        return match (true) {
            $regle instanceof BigRational => new self($regle, null, $rang),
            is_string($regle) => new self(null, $regle, $rang),
            $regle === RegleStatut::CompterZero => new self(BigRational::zero(), null, $rang),
            $regle === RegleStatut::Bloquer => new self(null, "{$tentative->statut->libelle()} : à régler avant le calcul", $rang),
            default => new self(null, null, $rang),
        };
    }
}
