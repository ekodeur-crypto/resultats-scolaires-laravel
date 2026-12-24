<?php

namespace App\Support\Resultats;

use App\Enums\PorteeCalcul;
use App\Enums\StatutCalcul;
use App\Enums\StatutExamen;
use App\Models\Calcul;
use App\Models\Examen;
use Illuminate\Database\Eloquent\Builder;

/** Ce qui reste à faire avant de rendre des résultats officiels (RB-NOT-013, RB-CAL-012). */
final class ControleCalcul
{
    /** Vrai si une note, une absence ou une règle a changé depuis ce calcul : il est à refaire. */
    public static function perime(Calcul $calcul): bool
    {
        return $calcul->statut !== StatutCalcul::Remplace
            && SourceCalcul::duCalcul($calcul)->donnees($calcul->classeAnnuelle)->empreinte() !== $calcul->empreinte;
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
