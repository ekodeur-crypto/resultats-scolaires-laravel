<?php

namespace App\Support;

use App\Enums\StatutAssociation;
use App\Models\Eleve;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Quels élèves un compte suit en famille : lui-même, ou ses enfants associés (SEC-003). */
final class Famille
{
    /** Le dossier de l'élève connecté ; null : ce compte n'est relié à aucun élève. */
    public static function eleve(User $compte): ?Eleve
    {
        return Eleve::query()->where('user_id', $compte->id)->first();
    }

    /** @return Collection<int, Eleve> enfants dont l'association est active */
    public static function enfants(User $compte): Collection
    {
        return Eleve::query()
            ->whereHas('associationsParentales', fn (Builder $q) => $q->where('statut', StatutAssociation::Active)
                ->whereHas('parent', fn (Builder $p) => $p->where('user_id', $compte->id)))
            ->with(['inscriptions' => fn ($q) => $q->latest('id')->with(['classeAnnuelle', 'anneeScolaire'])])
            ->orderBy('prenoms')->get();
    }
}
