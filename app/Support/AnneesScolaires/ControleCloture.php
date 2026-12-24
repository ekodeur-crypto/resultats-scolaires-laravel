<?php

namespace App\Support\AnneesScolaires;

use App\Enums\EtatPublication;
use App\Enums\EtatSaisie;
use App\Enums\StatutDecision;
use App\Enums\StatutDemandeCorrection;
use App\Enums\StatutExamen;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\DemandeCorrection;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\Inscription;
use App\Models\ResultatPublie;
use App\Support\Notes\ControleNotes;
use App\Support\Resultats\ControleCalcul;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/** Ce qui bloque la clôture d'une année et ce qui mérite attention (F-ANN-005, RB-ANN-005). */
final readonly class ControleCloture
{
    /**
     * @param  list<string>  $bloquants
     * @param  list<string>  $avertissements
     */
    private function __construct(public array $bloquants, public array $avertissements) {}

    public static function lire(AnneeScolaire $annee): self
    {
        $classes = $annee->classesAnnuelles()->whereHas('inscriptions', self::presents(...))->orderBy('libelle')->get();
        [$bloquants, $avertissements] = [[...self::examens($annee), ...self::demandes($annee)], []];

        foreach ($classes as $classe) {
            [$manques, $officiels] = self::resultats($annee, $classe);
            array_push($bloquants, ...$manques);
            array_push($avertissements, ...self::publications($classe, $officiels));
        }

        array_push($bloquants, ...self::situations($annee));
        array_push($avertissements, ...self::suite($annee));

        return new self($bloquants, $avertissements);
    }

    /** @return array{bloquants: list<string>, avertissements: list<string>} */
    public function anomalies(): array
    {
        return ['bloquants' => $this->bloquants, 'avertissements' => $this->avertissements];
    }

    /** @return list<string> */
    private static function examens(AnneeScolaire $annee): array
    {
        $constats = Examen::query()->where('annee_scolaire_id', $annee->id)->whereNotIn('statut', [StatutExamen::Clos, StatutExamen::Annule])
            ->orderBy('id')->get()->map(fn (Examen $e): string => "Examen « {$e->intitule} » : ni clos ni annulé.")->all();

        $feuilles = EpreuveClasse::query()->where('active', true)->where('statut_saisie', '!=', EtatSaisie::Verrouillee)
            ->whereHas('epreuve', fn (Builder $q) => $q->where('active', true))
            ->whereHas('examen', fn (Builder $q) => $q->where('annee_scolaire_id', $annee->id)->whereNot('statut', StatutExamen::Annule))
            ->whereHas('presences', fn (Builder $q) => ControleNotes::attendues($q))->count();

        return $feuilles === 0 ? $constats : [...$constats, "Feuilles de notes à verrouiller : {$feuilles}."];
    }

    /** @return list<string> */
    private static function demandes(AnneeScolaire $annee): array
    {
        $demandes = DemandeCorrection::query()->where('statut', StatutDemandeCorrection::Ouverte)
            ->whereHas('presence.epreuveClasse.examen', fn (Builder $q) => $q->where('annee_scolaire_id', $annee->id))->count();

        return $demandes === 0 ? [] : ["Demandes de correction en attente : {$demandes}."];
    }

    /** @return array{list<string>, list<Calcul>} manques, et résultats officiels de la classe */
    private static function resultats(AnneeScolaire $annee, ClasseAnnuelle $classe): array
    {
        [$manques, $officiels] = [[], []];
        // Un trimestre sans aucun examen pour cette classe n'a pas de résultat à valider.
        $periodes = $annee->periodes()->orderBy('numero')->get()->filter(fn ($p): bool => SourceCalcul::de($p)->examens()
            ->whereHas('classes', fn (Builder $q) => $q->where(['classe_annuelle_id' => $classe->id, 'active' => true]))->exists());

        foreach ([...$periodes->all(), $annee] as $source) {
            $nom = $source instanceof AnneeScolaire ? 'année' : $source->libelle;
            $calcul = SourceCalcul::de($source)->officiel($classe);

            if ($calcul === null) {
                $manques[] = "{$classe->libelle}, {$nom} : résultats non validés.";
            } elseif (ControleCalcul::perime($calcul)) {
                $manques[] = "{$classe->libelle}, {$nom} : résultats à refaire.";
            } else {
                $officiels[] = $calcul;
            }
        }

        return [$manques, $officiels];
    }

    /** @return list<string> « Situations des élèves définies » (F-ANN-005) */
    private static function situations(AnneeScolaire $annee): array
    {
        $constats = $annee->classesAnnuelles()->orderBy('libelle')->withCount(['inscriptions as sans_decision' => fn (Builder $q) => self::presents($q)
            ->whereNotExists(fn ($d) => $d->from('decisions')->whereColumn('decisions.inscription_id', 'inscriptions.id')->where('decisions.statut', StatutDecision::Validee->value))])
            ->get()->filter(fn (ClasseAnnuelle $c): bool => $c->sans_decision > 0)
            ->map(fn (ClasseAnnuelle $c): string => "{$c->libelle} : élèves sans décision validée : {$c->sans_decision}.")->values()->all();
        $attente = $annee->inscriptions()->whereIn('statut', [StatutInscription::EnPreparation, StatutInscription::EnAttenteValidation])->count();

        return $attente === 0 ? $constats : [...$constats, "Inscriptions encore en préparation ou en attente : {$attente}."];
    }

    /**
     * @param  list<Calcul>  $officiels
     * @return list<string>
     */
    private static function publications(ClasseAnnuelle $classe, array $officiels): array
    {
        $constats = [];

        foreach ($officiels as $calcul) {
            $publies = ResultatPublie::query()->where('courant', true)->whereHas('publicationClasse', fn (Builder $q) => $q
                ->where(['calcul_id' => $calcul->id, 'statut' => EtatPublication::Publiee]))->count();
            $manquants = $calcul->resultats()->count() - $publies;

            if ($manquants > 0) {
                $constats[] = "{$classe->libelle}, ".($calcul->periode?->libelle ?? 'année')." : résultats non publiés : {$manquants}.";
            }
        }

        return $constats;
    }

    /** @return list<string> */
    private static function suite(AnneeScolaire $annee): array
    {
        $suspendues = $annee->inscriptions()->where('statut', StatutInscription::Suspendue)->count();
        // Une décision qui vise un niveau appelle une inscription (RB-DEL-008).
        $sansSuite = self::presents($annee->inscriptions())->whereExists(fn ($d) => $d->from('decisions')
            ->whereColumn('decisions.inscription_id', 'inscriptions.id')->where('decisions.statut', StatutDecision::Validee->value)->whereNotNull('decisions.niveau_vise_id'))
            ->whereNotExists(fn ($i) => $i->from('inscriptions as suivantes')->join('annees_scolaires as a', 'a.id', '=', 'suivantes.annee_scolaire_id')
                ->whereColumn('suivantes.eleve_id', 'inscriptions.eleve_id')->where('suivantes.statut', '!=', StatutInscription::Annulee->value)
                ->whereDate('a.date_debut', '>', $annee->date_fin->toDateString()))->count();

        return array_values(array_filter([
            $suspendues === 0 ? null : "Inscriptions suspendues : {$suspendues}.",
            $sansSuite === 0 ? null : "Élèves sans inscription préparée pour l’année suivante : {$sansSuite}.",
        ]));
    }

    /**
     * Élèves encore dans l'école : inscrits, sans départ.
     *
     * @template T of Builder<Inscription>|Relation
     *
     * @param  T  $inscriptions
     * @return T
     */
    private static function presents(Builder|Relation $inscriptions): Builder|Relation
    {
        return $inscriptions->where('inscriptions.statut', StatutInscription::Validee)->whereDoesntHave('depart');
    }
}
