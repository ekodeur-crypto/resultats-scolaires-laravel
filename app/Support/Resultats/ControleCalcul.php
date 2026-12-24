<?php

namespace App\Support\Resultats;

use App\Enums\PorteeCalcul;
use App\Enums\StatutCalcul;
use App\Enums\StatutExamen;
use App\Models\Calcul;
use App\Models\Examen;
use App\Models\SourceResultat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Ce qui reste à faire avant de rendre des résultats officiels (RB-NOT-013, RB-CAL-012). */
final class ControleCalcul
{
    /** Vrai si une note, une absence ou une règle a changé depuis ce calcul : il est à refaire. */
    public static function perime(Calcul $calcul): bool
    {
        if ($calcul->statut === StatutCalcul::Remplace) {
            return false;
        }

        // Une année ne lit pas les notes : elle est à refaire dès qu'une de ses périodes l'est.
        return SourceCalcul::duCalcul($calcul)->donnees($calcul->classeAnnuelle)->empreinte() !== $calcul->empreinte
            || ($calcul->portee === PorteeCalcul::Annee && self::sources($calcul)->contains(self::perime(...)));
    }

    /** @return Collection<int, Calcul> calculs de périodes dont une année est faite */
    private static function sources(Calcul $annuel): Collection
    {
        $resultats = SourceResultat::query()->whereIn('resultat_id', $annuel->resultats()->select('id'))->select('source_id');

        return Calcul::query()->whereHas('resultats', fn (Builder $q) => $q->whereIn('id', $resultats))->get();
    }

    /** @return list<string> examens de cette classe encore à clore ou à annuler */
    public static function examensNonClos(Calcul $calcul): array
    {
        // Une année repose sur des périodes déjà validées.
        return $calcul->portee === PorteeCalcul::Annee ? [] : SourceCalcul::duCalcul($calcul)->examens()
            ->where('statut', '!=', StatutExamen::Clos)
            ->whereHas('classes', fn (Builder $q) => $q->where(['classe_annuelle_id' => $calcul->classe_annuelle_id, 'active' => true]))
            ->get()->map(fn (Examen $e): string => "« {$e->intitule} » n’est pas clos.")->all();
    }
}
