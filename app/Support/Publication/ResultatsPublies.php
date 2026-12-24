<?php

namespace App\Support\Publication;

use App\Models\Eleve;
use App\Models\PublicationClasse;
use App\Models\ResultatPublie;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Consultation : l'élève lit ses résultats publiés, le parent ceux de ses enfants associés (REC-021, REC-022, RB-ADM-006). */
final class ResultatsPublies
{
    /** @return Collection<int, ResultatPublie> du plus récent au plus ancien ; vide : rien n'est publié */
    public static function lister(User $lecteur, ?Eleve $eleve = null): Collection
    {
        return self::requete($lecteur)->when($eleve, fn (Builder $q) => $q->whereRelation('inscription', 'eleve_id', $eleve->id))
            ->with(['publicationClasse.publication', 'inscription.eleve'])->orderByDesc('id')->get();
    }

    /** Un identifiant changé à la main donne le même refus, que le résultat existe ou non (SEC-003). */
    public static function lire(User $lecteur, int $id): ResultatPublie
    {
        return self::requete($lecteur)->with('publicationClasse.publication')->find($id)
            ?? throw new AuthorizationException('Vous n’avez pas ce droit ici.');
    }

    /** @return Builder<PublicationClasse> historique pour l'administration, le plus récent d'abord (F-PUB-007) */
    public static function historique(User $lecteur): Builder
    {
        return Autorisation::limiter(PublicationClasse::query(), $lecteur, 'publications.consulter')
            ->with(['publication.publieePar', 'publication.examen', 'publication.periode', 'classeAnnuelle', 'calcul', 'operations.auteur'])
            ->withCount('resultats')->orderByDesc('id');
    }

    /** @return Builder<ResultatPublie> */
    private static function requete(User $lecteur): Builder
    {
        return Autorisation::limiter(ResultatPublie::visibles(ResultatPublie::query()), $lecteur, 'publications.consulter');
    }
}
