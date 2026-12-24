<?php

namespace App\Support\Archives;

use App\Enums\StatutAnnee;
use App\Enums\StatutCalcul;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\Decision;
use App\Models\Document;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use App\Models\ResultatPublie;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Consultation des années passées, en lecture seule (F-ARC-001 à 006, RB-ARC-001 à 006, RB-ANN-007, REC-024). */
final class Archives
{
    /** Du plus large au plus limité ; chacun garde son périmètre. */
    private const ADMINISTRATION = ['archives.consulter', 'archives.consulter_pedagogiques'];

    private const FAMILLE = ['archives.consulter_son_historique', 'archives.consulter_historique_enfant'];

    /** @return Builder<AnneeScolaire> années clôturées, la plus récente d'abord, avec `classes` et `eleves` */
    public static function annees(User $lecteur): Builder
    {
        return Autorisation::limiter(AnneeScolaire::query(), $lecteur, self::permission($lecteur, self::ADMINISTRATION))
            ->where('statut', StatutAnnee::Cloturee)->orderByDesc('date_debut')
            ->withCount(['classesAnnuelles as classes', 'inscriptions as eleves' => fn (Builder $q) => $q->whereIn('statut', [StatutInscription::Validee, StatutInscription::Terminee])]);
    }

    /**
     * Parcours d'un élève pour l'administration et ses enseignants : chaque partie se limite au périmètre du lecteur (F-ARC-005).
     *
     * @return Collection<int, array{inscription: Inscription, resultats: Collection<int, Resultat>, matieres: Collection<int, ResultatMatiere>, decisions: Collection<int, Decision>, documents: Collection<int, Document>}>
     */
    public static function parcours(User $lecteur, Eleve $eleve): Collection
    {
        $permission = self::permission($lecteur, self::ADMINISTRATION);
        Autorisation::exiger($lecteur, $permission, $eleve);
        $limiter = fn (Builder $q): Builder => Autorisation::limiter($q, $lecteur, $permission);
        $officiel = fn (Builder $q): Builder => $q->where('statut', StatutCalcul::Valide);

        return $limiter(Inscription::query())->where('eleve_id', $eleve->id)->where('statut', '!=', StatutInscription::Annulee)
            ->with(['anneeScolaire', 'classeAnnuelle', 'changementsClasse', 'depart'])->get()->sortByDesc('anneeScolaire.date_debut')->values()
            ->map(fn (Inscription $i): array => [
                'inscription' => $i,
                'resultats' => $limiter(Resultat::query())->where('inscription_id', $i->id)->whereHas('calcul', $officiel)->with(['calcul.periode', 'calcul.examen', 'calcul.parametresCalcul'])->orderBy('id')->get(),
                'matieres' => $limiter(ResultatMatiere::query())->whereHas('resultat', fn (Builder $r) => $r->where('inscription_id', $i->id)->whereHas('calcul', $officiel))->with(['matiere', 'resultat.calcul'])->orderBy('id')->get(),
                'decisions' => $limiter(Decision::query())->where('inscription_id', $i->id)->with(['choix', 'operations.auteur'])->get(),
                // Toutes les versions : une ancienne reste consultable (F-ARC-004).
                'documents' => $limiter(Document::query())->whereRelation('resultat', 'inscription_id', $i->id)->orderBy('id')->get(),
            ]);
    }

    /**
     * Parcours lu par l'élève ou son parent : seulement ce qui est publié, par année (REC-021, REC-022).
     *
     * @return Collection<string, Collection<int, ResultatPublie>>
     */
    public static function parcoursPublie(User $lecteur, Eleve $eleve): Collection
    {
        $permission = self::permission($lecteur, self::FAMILLE);
        Autorisation::exiger($lecteur, $permission, $eleve);

        return Autorisation::limiter(ResultatPublie::visibles(ResultatPublie::query()), $lecteur, $permission)
            ->whereRelation('inscription', 'eleve_id', $eleve->id)->with(['inscription.anneeScolaire', 'inscription.classeAnnuelle'])->orderBy('id')->get()
            ->sortByDesc('inscription.anneeScolaire.date_debut')->groupBy('inscription.anneeScolaire.intitule');
    }

    /** @param  list<string>  $permissions */
    private static function permission(User $lecteur, array $permissions): string
    {
        return array_find($permissions, fn (string $p): bool => Autorisation::peut($lecteur, $p))
            ?? throw new AuthorizationException('Vous n’avez pas ce droit ici.');
    }
}
