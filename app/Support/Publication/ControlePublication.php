<?php

namespace App\Support\Publication;

use App\Enums\EtatResultat;
use App\Enums\PorteeCalcul;
use App\Enums\StatutAssociation;
use App\Enums\StatutCompte;
use App\Enums\StatutDecision;
use App\Enums\StatutDemandeCorrection;
use App\Models\Appreciation;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Decision;
use App\Models\DemandeCorrection;
use App\Models\Eleve;
use App\Models\Resultat;
use App\Support\Documents\ContenuReleve;
use App\Support\Resultats\ControleCalcul;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Ce qui empêche de publier une classe, et ce qui mérite attention (F-PUB-002, RB-PUB-001). */
final readonly class ControlePublication
{
    /**
     * @param  Collection<int, Resultat>  $resultats
     * @param  list<string>  $bloquants
     * @param  list<string>  $avertissements
     */
    private function __construct(
        public ClasseAnnuelle $classe,
        public ?Calcul $calcul,
        public Collection $resultats,
        public array $bloquants,
        public array $avertissements,
    ) {}

    /** @param  ?list<int>  $inscriptions  null : toute la classe */
    public static function lire(SourceCalcul $source, ClasseAnnuelle $classe, bool $avecRang, bool $avecDecision, ?array $inscriptions = null): self
    {
        $calcul = $source->officiel($classe);

        if ($calcul === null) {
            return new self($classe, null, collect(), ['Les résultats ne sont pas validés.'], []);
        }

        $resultats = $calcul->resultats()->when($inscriptions !== null, fn (Builder $q) => $q->whereIn('inscription_id', $inscriptions))
            ->with(ContenuReleve::relations())->orderBy('id')->get();
        $eleves = $resultats->pluck('inscription_id');
        $bloquants = $avertissements = [];

        if (ControleCalcul::perime($calcul)) {
            $bloquants[] = 'Une note ou une règle a changé : refaites le calcul.';
        }

        $demandes = DemandeCorrection::query()->where('statut', StatutDemandeCorrection::Ouverte)
            ->whereHas('presence.participation', fn (Builder $q) => $q->whereIn('inscription_id', $eleves))
            ->whereHas('presence.epreuveClasse', fn (Builder $q) => $q->whereIn('examen_id', $source->examens()->select('id')))->count();

        if ($demandes > 0) {
            $bloquants[] = "Demandes de correction en attente : {$demandes}.";
        }

        if ($avecDecision) {
            $decisions = Decision::query()->where('statut', StatutDecision::Validee)->whereIn('inscription_id', $eleves)->with('resultat')->get();

            if ($decisions->count() < $eleves->count()) {
                $bloquants[] = 'Élèves sans décision validée : '.($eleves->count() - $decisions->count()).'.';
            }

            if ($decisions->contains(fn (Decision $d): bool => $d->resultat->calcul_id !== $calcul->id)) {
                $avertissements[] = 'Des décisions ont été prises sur des résultats refaits depuis.';
            }
        }

        $sansMoyenne = $resultats->where('etat', '!=', EtatResultat::Complet)->count();

        if ($sansMoyenne > 0) {
            $avertissements[] = "Élèves sans moyenne : {$sansMoyenne}.";
        }

        if ($avecRang && (new ContenuReleve($calcul))->classement() === null) {
            $avertissements[] = 'Aucun classement pour ces résultats : le rang ne s’affichera pas.';
        }

        if ($source->portee === PorteeCalcul::Periode) {
            $appreciees = Appreciation::query()->where('periode_id', $source->periodeId)->whereNull('matiere_id')->whereIn('inscription_id', $eleves)->count();

            if ($appreciees < $eleves->count()) {
                $avertissements[] = 'Élèves sans appréciation générale : '.($eleves->count() - $appreciees).'.';
            }
        }

        $sansLecteur = self::sansLecteur($resultats);

        if ($sansLecteur > 0) {
            $avertissements[] = "Élèves dont ni le compte ni celui d’un parent n’est actif : {$sansLecteur}.";
        }

        return new self($classe, $calcul, $resultats, $bloquants, $avertissements);
    }

    /** @param  Collection<int, Resultat>  $resultats */
    private static function sansLecteur(Collection $resultats): int
    {
        $actif = fn (Builder $q) => $q->where('statut', StatutCompte::Actif);

        return Eleve::query()->whereIn('id', $resultats->pluck('inscription.eleve_id'))
            ->whereDoesntHave('utilisateur', $actif)
            ->whereDoesntHave('associationsParentales', fn (Builder $q) => $q->where('statut', StatutAssociation::Active)->whereHas('parent.utilisateur', $actif))
            ->count();
    }
}
