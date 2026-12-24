<?php

namespace App\Support\Resultats;

use App\Enums\EtatSaisie;
use App\Enums\NatureExamen;
use App\Enums\PorteeCalcul;
use App\Enums\StatutExamen;
use App\Enums\StatutParticipation;
use App\Models\ClasseAnnuelle;
use App\Models\Epreuve;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\ExamenMatiere;
use App\Models\Participation;
use App\Models\ParticipationEpreuve;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Notes d'une classe pour un examen, ou pour tous les examens ouverts ou clos d'une période. */
final readonly class DonneesExamens implements DonneesCalcul
{
    /**
     * @param  array<int, array<int, array{coefficient: string, examens: list<array{examen: Examen, epreuves: list<list<array{epreuve: Epreuve, presence: ?ParticipationEpreuve}>>}>}>>  $dossiers
     *                                                                                                                                                                                              par inscription puis par matière ; chaque épreuve est la liste de ses tentatives, l'initiale d'abord
     * @param  Collection<int, EpreuveClasse>  $feuilles
     * @param  Collection<int, Examen>  $examens
     */
    private function __construct(public array $dossiers, private Collection $feuilles, private Collection $examens) {}

    public static function lire(SourceCalcul $source, ClasseAnnuelle $classe): self
    {
        $examens = $source->examens()->whereIn('statut', [StatutExamen::Ouvert, StatutExamen::Clos])
            ->orderBy('date_fin')->orderBy('id')->get()->keyBy('id');
        $participations = self::participations($source, $classe, $examens);
        $utilises = $participations->flatten()->map(fn (Participation $p): string => self::paire($p))->unique()->all();

        $feuilles = EpreuveClasse::query()->with(['epreuve', 'classeAnnuelle', 'matiere'])
            ->whereIn('examen_id', $examens->keys())->where('active', true)->whereRelation('epreuve', 'active', true)
            ->withCount(['presences as eleves' => fn (Builder $q) => $q->whereRelation('participation', 'statut', StatutParticipation::Active)])
            ->orderBy('epreuve_id')->get()
            ->filter(fn (EpreuveClasse $f): bool => in_array(self::paire($f), $utilises, true));
        $matieres = ExamenMatiere::query()->whereIn('examen_id', $examens->keys())->where('active', true)->get()
            ->keyBy(fn (ExamenMatiere $m): string => self::paire($m)."-{$m->matiere_id}");
        // Une matière retirée de l'examen ne compte plus, même si ses épreuves restent.
        $feuilles = $feuilles->filter(fn (EpreuveClasse $f): bool => $matieres->has(self::paire($f)."-{$f->matiere_id}"));
        $parPaire = $feuilles->groupBy(fn (EpreuveClasse $f): string => self::paire($f));
        $dossiers = [];

        foreach ($participations as $inscription => $siennes) {
            $dossiers[$inscription] = [];

            foreach ($siennes as $participation) {
                $initiales = ($parPaire[self::paire($participation)] ?? collect())->reject(fn (EpreuveClasse $f): bool => $f->epreuve->estRattrapage());

                foreach ($initiales->groupBy('matiere_id') as $matiere => $lignes) {
                    // Le dernier examen de la période donne son coefficient (décision 0012, R8).
                    $dossiers[$inscription][$matiere]['coefficient'] = $matieres[self::paire($participation)."-{$matiere}"]->coefficient;
                    $dossiers[$inscription][$matiere]['examens'][] = [
                        'examen' => $examens[$participation->examen_id],
                        'epreuves' => $lignes->map(fn (EpreuveClasse $f): array => self::tentatives($participation, $f, $feuilles))->values()->all(),
                    ];
                }
            }
        }

        return new self($dossiers, $feuilles, $examens->only($participations->flatten()->pluck('examen_id')->unique()->all()));
    }

    public function blocages(): array
    {
        $blocages = $this->dossiers === [] ? ['Aucun élève de cette classe n’a passé d’examen ouvert ou clos.'] : [];

        foreach ($this->examens as $examen) {
            if ($examen->configuration_validee_le === null) {
                $blocages[] = "« {$examen->intitule} » : la configuration a changé, validez-la de nouveau.";
            }
        }

        foreach ($this->feuilles as $feuille) {
            if ($feuille->eleves > 0 && ! in_array($feuille->statut_saisie, [EtatSaisie::Validee, EtatSaisie::Verrouillee], true)) {
                $blocages[] = "{$feuille->classeAnnuelle->libelle}, {$feuille->epreuve->libelle} : notes à valider.";
            }
        }

        if ($this->examens->pluck('base_commune')->unique()->count() > 1) {
            $blocages[] = 'Les examens de cette période n’ont pas la même base de notation.';
        }

        return $blocages;
    }

    public function baseCommune(): string
    {
        return $this->examens->first()->base_commune;
    }

    public function empreinte(): string
    {
        $resume = [];

        foreach ($this->dossiers as $inscription => $matieres) {
            foreach ($matieres as $matiere => $donnees) {
                foreach ($donnees['examens'] as $lot) {
                    $resume[] = [$inscription, $matiere, $donnees['coefficient'], [...array_values($lot['examen']->only([
                        'id', 'coefficient', 'base_commune', 'regle_absence_justifiee', 'regle_absence_injustifiee', 'regle_dispense', 'regle_non_evalue', 'regle_rattrapage',
                        // Une composition garde l'empreinte d'avant les notes de classe : ses anciens résultats restent valables.
                    ])), ...($lot['examen']->nature === NatureExamen::Classe ? ['classe'] : [])], array_map(fn (array $tentatives): array => array_map(fn (array $t): array => [
                        $t['epreuve']->id, $t['epreuve']->poids, $t['epreuve']->note_maximale, $t['presence']?->statut, $t['presence']?->note?->valeur,
                    ], $tentatives), $lot['epreuves'])];
                }
            }
        }

        return hash('sha256', json_encode($resume, JSON_THROW_ON_ERROR));
    }

    /**
     * Pour une période, un élève qui a changé de classe est compté dans celle de son dernier examen, avec toutes ses notes (RB-ELE-007).
     *
     * @param  Collection<int, Examen>  $examens
     * @return Collection<int, Collection<int, Participation>> par inscription, dans l'ordre des examens
     */
    private static function participations(SourceCalcul $source, ClasseAnnuelle $classe, Collection $examens): Collection
    {
        $actives = fn (): Builder => Participation::query()->whereIn('examen_id', $examens->keys())->where('statut', StatutParticipation::Active);
        $ordre = $examens->keys()->flip();

        return $actives()->whereIn('inscription_id', $actives()->where('classe_annuelle_id', $classe->id)->select('inscription_id'))
            ->with(['presences.note', 'presences.epreuveClasse.epreuve'])->orderBy('inscription_id')->get()
            ->when($source->portee === PorteeCalcul::Examen, fn (Collection $c) => $c->where('classe_annuelle_id', $classe->id))
            ->groupBy('inscription_id')
            ->map(fn (Collection $siennes): Collection => $siennes->sortBy(fn (Participation $p): int => $ordre[$p->examen_id])->values())
            ->filter(fn (Collection $siennes): bool => $siennes->last()->classe_annuelle_id === $classe->id);
    }

    /**
     * @param  Collection<int, EpreuveClasse>  $feuilles
     * @return list<array{epreuve: Epreuve, presence: ?ParticipationEpreuve}>
     */
    private static function tentatives(Participation $participation, EpreuveClasse $initiale, Collection $feuilles): array
    {
        $rattrapages = $participation->presences
            ->filter(fn (ParticipationEpreuve $p): bool => $p->epreuveClasse->epreuve->epreuve_initiale_id === $initiale->epreuve_id
                && $feuilles->contains('id', $p->epreuve_classe_id))
            ->sortBy(fn (ParticipationEpreuve $p): array => [$p->epreuveClasse->epreuve->date, $p->epreuveClasse->epreuve_id])
            ->map(fn (ParticipationEpreuve $p): array => ['epreuve' => $p->epreuveClasse->epreuve, 'presence' => $p]);

        return [['epreuve' => $initiale->epreuve, 'presence' => $participation->presences->firstWhere('epreuve_classe_id', $initiale->id)], ...$rattrapages->values()->all()];
    }

    private static function paire(Participation|EpreuveClasse|ExamenMatiere $ligne): string
    {
        return "{$ligne->examen_id}-{$ligne->classe_annuelle_id}";
    }
}
