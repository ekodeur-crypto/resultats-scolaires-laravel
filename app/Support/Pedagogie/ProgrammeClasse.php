<?php

namespace App\Support\Pedagogie;

use App\Models\ClasseAnnuelle;
use App\Models\Matiere;
use App\Models\MatiereEnseignee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/** Matières d'une classe et coefficient applicable : le plus précis gagne, classe, puis série, puis niveau (RB-PED-002, MCD Q5). */
final class ProgrammeClasse
{
    /**
     * Une ligne par matière, la plus précise.
     *
     * @return Collection<int, MatiereEnseignee>
     */
    public static function matieres(ClasseAnnuelle $classe): Collection
    {
        return self::lignes($classe)->unique('matiere_id')
            ->sortBy(fn (MatiereEnseignee $m): array => [$m->ordre_affichage ?? PHP_INT_MAX, $m->matiere->libelle])->values();
    }

    /** Coefficient en décimal exact, ou null si aucun n'est fixé à cette date : jamais une valeur par défaut. */
    public static function coefficient(ClasseAnnuelle $classe, Matiere $matiere, Carbon $date): ?string
    {
        foreach (self::lignes($classe)->where('matiere_id', $matiere->id) as $ligne) {
            $valeur = $ligne->coefficientAu($date);

            if ($valeur !== null) {
                return $valeur;
            }
        }

        return null;
    }

    /** @return Collection<int, MatiereEnseignee> de la plus précise à la plus générale */
    private static function lignes(ClasseAnnuelle $classe): Collection
    {
        return MatiereEnseignee::query()->with('matiere')
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->where(fn (Builder $q) => $q
                ->where('classe_annuelle_id', $classe->id)
                ->orWhere(fn (Builder $contexte) => $contexte->whereNull('classe_annuelle_id')
                    ->where(fn (Builder $n) => $n->whereNull('niveau_id')->orWhere('niveau_id', $classe->niveau_id))
                    ->where(fn (Builder $s) => $s->whereNull('serie_id')->orWhere('serie_id', $classe->serie_id))))
            ->orderBy('id')->get()
            ->sortByDesc(fn (MatiereEnseignee $m): int => match (true) {
                $m->classe_annuelle_id !== null => 4,
                $m->serie_id !== null && $m->niveau_id !== null => 3,
                $m->serie_id !== null => 2,
                default => 1,
            })->values();
    }
}
