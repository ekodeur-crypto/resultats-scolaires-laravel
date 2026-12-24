<?php

namespace App\Support\Deliberations;

use App\Calcul\ConditionEvaluee;
use App\Calcul\Progression;
use App\Enums\EtatResultat;
use App\Enums\MesureProgression;
use App\Enums\PerimetreClassement;
use App\Enums\PorteeCalcul;
use App\Models\Calcul;
use App\Models\Classement;
use App\Models\ConditionProgression;
use App\Models\Rang;
use App\Models\RegleProgression;
use App\Models\Resultat;
use App\Models\VersionProgression;
use Brick\Math\BigRational;
use Brick\Math\Exception\RoundingNecessaryException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Applique les règles de l'école aux résultats annuels d'une classe. Une proposition reste une recommandation (RB-DEL-002). */
final class Propositions
{
    /** Ce qui manque pour appliquer ces règles ; null : rien. */
    public static function manque(VersionProgression $version, Calcul $calcul): ?string
    {
        $utiliseLeRang = $version->reglesPour($calcul->classeAnnuelle)
            ->contains(fn (RegleProgression $r): bool => $r->conditions->contains('mesure', MesureProgression::Rang));

        if (! $utiliseLeRang) {
            return null;
        }

        $classe = Classement::query()->where(['portee' => PorteeCalcul::Annee, 'perimetre' => PerimetreClassement::Classe])->whereNull('matiere_id')
            ->whereIn('id', Rang::query()->select('classement_id')->whereHas('resultat', fn (Builder $q) => $q->where('calcul_id', $calcul->id)))->exists();

        return $classe ? null : 'Une règle utilise le rang : générez d’abord le classement annuel de cette classe.';
    }

    /** @return Collection<int, array{resultat: Resultat, regle: ?RegleProgression, explication: ?list<array<string, mixed>>}> */
    public static function pour(VersionProgression $version, Calcul $calcul): Collection
    {
        $version->loadMissing(['regles.conditions', 'regles.typeDecision']);
        $regles = $version->reglesPour($calcul->classeAnnuelle)->keyBy('id');

        return $calcul->resultats()->with(['matieres', 'sources.source.calcul.periode', 'inscription.classeAnnuelle', 'inscription.anneeScolaire'])->orderBy('id')->get()
            ->map(function (Resultat $resultat) use ($version, $regles): array {
                // Sans moyenne, le proviseur décide seul.
                if ($resultat->etat !== EtatResultat::Complet) {
                    return ['resultat' => $resultat, 'regle' => null, 'explication' => null];
                }

                $mesures = new Mesures($resultat, $version->valeur_comparee);
                $evaluees = $regles->map(fn (RegleProgression $r): array => $r->conditions->map(
                    fn (ConditionProgression $c): ConditionEvaluee => new ConditionEvaluee($mesures->mesurer($c), $c->comparaison, $c->valeur))->all())->all();
                $regle = $regles->get(Progression::choisir($evaluees) ?? 0);

                return ['resultat' => $resultat, 'regle' => $regle, 'explication' => $regle?->conditions->values()->map(fn (ConditionProgression $c, int $i): array => [
                    ...$c->only(['matiere_id', 'numero_periode', 'seuil', 'valeur']),
                    'mesure' => $c->mesure->value,
                    'comparaison' => $c->comparaison->value,
                    'obtenu' => self::lisible($evaluees[$regle->id][$i]->mesure),
                ])->all()];
            });
    }

    /** « 9.429 » si le nombre s'écrit exactement, sinon la fraction (« 89/7 ») : jamais une valeur arrondie. */
    private static function lisible(?BigRational $mesure): ?string
    {
        try {
            return $mesure?->toBigDecimal()->toString();
        } catch (RoundingNecessaryException) {
            return $mesure->toString();
        }
    }
}
