<?php

namespace App\Support\Deliberations;

use App\Enums\MesureProgression;
use App\Enums\PerimetreClassement;
use App\Enums\StatutExamen;
use App\Enums\StatutInscription;
use App\Enums\StatutNote;
use App\Enums\StatutParticipation;
use App\Enums\ValeurComparee;
use App\Models\Classement;
use App\Models\ConditionProgression;
use App\Models\Inscription;
use App\Models\ParticipationEpreuve;
use App\Models\Rang;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use App\Models\SourceResultat;
use Brick\Math\BigRational;
use Illuminate\Database\Eloquent\Builder;

/** Mesures d'un élève pour les règles de l'école, à partir de son résultat annuel. */
final readonly class Mesures
{
    public function __construct(private Resultat $resultat, private ValeurComparee $valeur) {}

    public function mesurer(ConditionProgression $condition): ?BigRational
    {
        return match ($condition->mesure) {
            MesureProgression::MoyenneAnnee => $this->moyenne($this->resultat),
            MesureProgression::MoyennePeriode => $this->moyenne($this->resultat->sources
                ->first(fn (SourceResultat $s): bool => $s->source->calcul->periode->numero === $condition->numero_periode)?->source),
            MesureProgression::MoyenneMatiere => $this->moyenne($this->resultat->matieres->firstWhere('matiere_id', $condition->matiere_id)),
            // Une matière au coefficient 0 ne compte pas pour le passage non plus (décision 0017).
            MesureProgression::MatieresSous => BigRational::of($this->resultat->matieres->where('coefficient', '>', 0)
                ->filter(fn (ResultatMatiere $m): bool => $this->moyenne($m)?->isLessThan($condition->seuil) ?? false)->count()),
            MesureProgression::Rang => self::entier(self::rang($this->resultat)),
            MesureProgression::AbsencesInjustifiees => self::entier(self::absences($this->resultat->inscription)),
            MesureProgression::NiveauDejaFait => self::entier(self::fois($this->resultat->inscription)),
            MesureProgression::AnneeIncomplete => self::entier((int) $this->resultat->partiel),
        };
    }

    /** Rang dans le dernier classement général de sa classe. */
    public static function rang(Resultat $resultat): ?int
    {
        return Rang::query()->where('resultat_id', $resultat->id)
            ->whereHas('classement', fn (Builder $q) => $q->where('perimetre', PerimetreClassement::Classe)->whereNull('matiere_id'))
            ->orderByDesc(Classement::query()->select('version')->whereColumn('classements.id', 'rangs.classement_id'))
            ->value('rang');
    }

    public static function absences(Inscription $inscription): int
    {
        return ParticipationEpreuve::query()->where('statut', StatutNote::AbsenceInjustifiee)
            ->whereHas('participation', fn (Builder $q) => $q->where(['inscription_id' => $inscription->id, 'statut' => StatutParticipation::Active])
                ->whereHas('examen', fn (Builder $e) => $e->whereIn('statut', [StatutExamen::Ouvert, StatutExamen::Clos])))
            ->whereHas('epreuveClasse', fn (Builder $q) => $q->where('active', true)->whereRelation('epreuve', 'active', true))
            ->count();
    }

    /** Années précédentes au même niveau, connues de la plateforme. */
    private static function fois(Inscription $inscription): int
    {
        return Inscription::query()->where('eleve_id', $inscription->eleve_id)
            ->whereIn('statut', [StatutInscription::Validee, StatutInscription::Suspendue, StatutInscription::Terminee])
            ->whereRelation('classeAnnuelle', 'niveau_id', $inscription->classeAnnuelle->niveau_id)
            ->whereRelation('anneeScolaire', 'date_debut', '<', $inscription->anneeScolaire->date_debut->toDateString())
            ->count();
    }

    private function moyenne(Resultat|ResultatMatiere|null $ligne): ?BigRational
    {
        $valeur = $this->valeur === ValeurComparee::Exacte ? $ligne?->moyenne_exacte : $ligne?->moyenne_officielle;

        return $valeur === null ? null : BigRational::of($valeur);
    }

    private static function entier(?int $valeur): ?BigRational
    {
        return $valeur === null ? null : BigRational::of($valeur);
    }
}
