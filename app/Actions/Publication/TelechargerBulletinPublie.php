<?php

namespace App\Actions\Publication;

use App\Actions\Concerns\RefuseOperation;
use App\Models\ResultatPublie;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use App\Support\Bulletins\RenduBulletin;
use App\Support\Documents\Fichier;
use App\Support\Publication\ResultatsPublies;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;

/**
 * L'élève et ses parents téléchargent le bulletin publié (RB-DOC-006, AUT-004 à 006). Un bulletin parle aussi du rang, de la
 * décision, des autres périodes et de l'année : ce que l'école n'a pas publié en est retiré (AUT-003, décision 0017).
 */
final class TelechargerBulletinPublie
{
    use RefuseOperation;

    public function executer(User $auteur, int $id): Fichier
    {
        $publie = ResultatsPublies::lire($auteur, $id);

        if (! Autorisation::peut($auteur, 'documents.consulter_les_siens', $publie) && ! Autorisation::peut($auteur, 'documents.consulter_enfants', $publie)) {
            throw new AuthorizationException('Vous n’avez pas ce droit ici.');
        }

        if ($publie->bulletin === null) {
            $this->refuser('document', 'Aucun bulletin pour ces résultats.');
        }

        $fichier = RenduBulletin::pdf(collect([$publie->bulletin]), fn (array $contenu): array => self::publiable($publie, $contenu));
        Journal::operation('documents.telecharger_bulletins', "document:{$publie->bulletin_id}", $auteur);

        return $fichier;
    }

    /**
     * @param  array<string, mixed>  $contenu
     * @return array<string, mixed>
     */
    public static function publiable(ResultatPublie $publie, array $contenu): array
    {
        $visibles = ResultatPublie::visibles(ResultatPublie::query())->where('inscription_id', $publie->inscription_id)->with('publicationClasse.publication')->get();
        $parPeriode = $visibles->whereNotNull('publicationClasse.publication.periode_id')->keyBy('publicationClasse.publication.periode_id');
        $annee = $visibles->first(fn (ResultatPublie $r): bool => $r->publicationClasse->publication->periode_id === null && $r->publicationClasse->publication->examen_id === null);
        $options = $publie->publicationClasse->publication;
        // La moyenne lue est celle publiée, pas une plus récente que la famille n'a pas encore reçue.
        $lire = fn (ResultatPublie $r, array $ligne): array => [...$ligne, 'moyenne' => $r->contenu['moyenne'], 'rang' => $r->publicationClasse->publication->avec_rang && $r->contenu['moyenne'] === $ligne['moyenne'] ? $ligne['rang'] : null];

        $contenu['periodes'] = array_values(array_map(fn (array $p): array => $lire($parPeriode[$p['periode_id']], $p),
            array_filter($contenu['periodes'], fn (array $p): bool => $parPeriode->has($p['periode_id']))));
        $contenu['annuelle'] = $contenu['annuelle'] === null || $annee === null ? null : $lire($annee, $contenu['annuelle']);

        if (! $options->avec_decision && ! $annee?->publicationClasse->publication->avec_decision) {
            $contenu['decision'] = null;
        }

        if (! $options->avec_rang) {
            $contenu['rang'] = null;
            $contenu['groupes'] = array_map(fn (array $g): array => [...$g, 'lignes' => array_map(fn (array $l): array => Arr::set($l, 'rang', null), $g['lignes'])], $contenu['groupes']);
        }

        return $contenu;
    }
}
