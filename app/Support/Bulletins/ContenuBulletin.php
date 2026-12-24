<?php

namespace App\Support\Bulletins;

use App\Calcul\Candidat;
use App\Calcul\Classement as Rangement;
use App\Calcul\Moyenne;
use App\Calcul\Statistiques;
use App\Enums\NatureExamen;
use App\Enums\PorteeCalcul;
use App\Enums\StatutCalcul;
use App\Enums\StatutDecision;
use App\Enums\TypeDocument;
use App\Enums\TypeInscription;
use App\Models\Affectation;
use App\Models\Appreciation;
use App\Models\Calcul;
use App\Models\Decision;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\MatiereEnseignee;
use App\Models\ModeleDocument;
use App\Models\NoteRetenue;
use App\Models\Periode;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use App\Models\SuiviScolaire;
use App\Support\Documents\EnLettres;
use App\Support\Documents\Identite;
use App\Support\Documents\Nombre;
use App\Support\Pedagogie\ProgrammeClasse;
use Brick\Math\BigDecimal;
use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Contenu figé d'un bulletin de période, tiré de résultats validés (F-DOC-001, RB-DOC-001 à 003, décision 0017). */
final class ContenuBulletin
{
    private readonly ModeleDocument $modele;

    /** @var array<string, mixed> */
    private readonly array $mise;

    /** @var array<string, ?string> */
    private readonly array $etablissement;

    /** @var array<int, array{int, bool}> rang et ex æquo, par ligne de matière */
    private array $rangsMatieres = [];

    /** @var array<int, array<int, array{int, bool}>> rangs généraux, par calcul puis par résultat */
    private array $rangsGeneraux = [];

    /** @var array<string, ?string> */
    private readonly array $statistiques;

    /** @var Collection<int, Collection<int, Resultat>> résultats validés des périodes d'avant et de l'année, par inscription */
    private readonly Collection $autres;

    /** @var array<int, string> */
    private readonly array $professeurs;

    /** @var array<int, int> */
    private readonly array $ordre;

    private readonly Collection $appreciations;

    private readonly Collection $suivis;

    private readonly Collection $decisions;

    private readonly bool $dernierePeriode;

    private readonly int $effectif;

    public function __construct(private readonly Calcul $calcul)
    {
        $calcul->loadMissing(['anneeScolaire', 'classeAnnuelle.titulaire', 'periode', 'parametresCalcul']);
        $this->modele = self::modele() ?? throw ValidationException::withMessages(['modele' => 'Enregistrez d’abord le modèle du bulletin.']);
        $this->mise = MiseEnPage::normaliser($this->modele->mise_en_page ?? []);
        $this->etablissement = Identite::lire();

        $resultats = Resultat::query()->where('calcul_id', $calcul->id)->with('matieres')->get();
        $eleves = $resultats->pluck('inscription_id');
        $this->effectif = $resultats->count();
        $this->statistiques = $this->statistiques($resultats);

        foreach ($resultats->flatMap->matieres->groupBy('matiere_id') as $lignes) {
            $this->rangsMatieres += $this->ranger($calcul, $lignes->pluck('moyenne_officielle', 'id'));
        }

        $periode = $calcul->periode;
        $this->dernierePeriode = Periode::query()->where(['annee_scolaire_id' => $calcul->annee_scolaire_id, 'type' => $periode->type])->max('numero') === $periode->numero;
        $this->autres = Resultat::query()->whereIn('inscription_id', $eleves)
            ->whereHas('calcul', fn (Builder $q) => $q->where(['annee_scolaire_id' => $calcul->annee_scolaire_id, 'statut' => StatutCalcul::Valide])
                ->where(fn (Builder $q) => $q->where(fn (Builder $p) => $p->where('portee', PorteeCalcul::Periode)->whereRelation('periode', 'numero', '<', $periode->numero))
                    ->when($this->dernierePeriode, fn (Builder $a) => $a->orWhere('portee', PorteeCalcul::Annee))))
            ->with(['calcul.periode', 'calcul.parametresCalcul'])->get()->groupBy('inscription_id');

        $this->professeurs = $this->professeurs($periode);
        $this->ordre = ProgrammeClasse::matieres($calcul->classeAnnuelle)->map(fn (MatiereEnseignee $m): int => $m->matiere_id)->flip()->all();
        $this->appreciations = Appreciation::query()->where('periode_id', $periode->id)->whereIn('inscription_id', $eleves)->get()->groupBy('inscription_id');
        $this->suivis = SuiviScolaire::query()->where('periode_id', $periode->id)->whereIn('inscription_id', $eleves)->get()->keyBy('inscription_id');
        $this->decisions = ! $this->dernierePeriode ? collect() : Decision::query()->with(['choix', 'niveauVise', 'serieVisee'])
            ->where('statut', StatutDecision::Validee)->whereIn('inscription_id', $eleves)->get()->keyBy('inscription_id');
    }

    /** Modèle en service ; null : l'école n'a pas encore enregistré le sien. */
    public static function modele(): ?ModeleDocument
    {
        return ModeleDocument::query()->where(['type' => TypeDocument::Bulletin, 'actif' => true])->whereNotNull('mise_en_page')->orderByDesc('version')->first();
    }

    /** @return list<string> relations à charger sur les résultats */
    public static function relations(): array
    {
        return ['inscription.eleve', 'matieres.matiere', 'matieres.notes.epreuve.examen'];
    }

    /** @return array<string, mixed> */
    public function pour(Resultat $resultat): array
    {
        [$inscription, $eleve] = [$resultat->inscription, $resultat->inscription->eleve];
        $appreciations = $this->appreciations->get($inscription->id, collect());
        $suivi = $this->suivis->get($inscription->id);
        $decision = $this->decisions->get($inscription->id);
        $lignes = $resultat->matieres->sortBy(fn (ResultatMatiere $m): array => [$this->ordre[$m->matiere_id] ?? PHP_INT_MAX, $m->matiere->libelle])->values();
        [$annuels, $periodes] = $this->autres->get($inscription->id, collect())->partition(fn (Resultat $r): bool => $r->calcul->portee === PorteeCalcul::Annee);
        $moyenne = $this->officiel($resultat->moyenne_officielle);

        return [
            // Version du rendu : une nouvelle vue prend un nouveau numéro, les anciens bulletins gardent la leur.
            'modele' => 1,
            'mise' => $this->mise,
            'intitule' => $this->modele->intitule,
            'signataire' => ['fonction' => $this->modele->signataire_fonction, 'nom' => $this->modele->signataire_nom],
            'etablissement' => $this->etablissement,
            'eleve' => [
                'nom' => $eleve->nom, 'prenoms' => $eleve->prenoms, 'matricule' => $eleve->matricule,
                'date_naissance' => $eleve->date_naissance?->format('d/m/Y'), 'lieu_naissance' => $eleve->lieu_naissance,
                'nouveau' => in_array($inscription->type, [TypeInscription::PremiereInscription, TypeInscription::AdmissionEnCours], true),
                'redoublant' => $inscription->type === TypeInscription::Redoublement,
            ],
            'annee' => $this->calcul->anneeScolaire->intitule,
            'periode' => $this->calcul->periode->libelle,
            'classe' => $this->calcul->classeAnnuelle->libelle,
            'effectif' => $this->effectif,
            'titulaire' => self::nom($this->calcul->classeAnnuelle->titulaire),
            'base' => (string) Nombre::simple($this->calcul->base_commune),
            'groupes' => $this->groupes($lignes, $eleve, $appreciations->whereNotNull('matiere_id')->pluck('texte', 'matiere_id')->all()),
            'totaux' => $this->totaux($lignes),
            'moyenne' => $moyenne,
            'lettres' => $moyenne === null ? null : EnLettres::ecrire($moyenne),
            'mention' => $this->mention($resultat->moyenne_officielle),
            'rang' => $this->rangGeneral($resultat, $eleve),
            'statistiques' => $this->statistiques,
            'periodes' => $periodes->sortBy('calcul.periode.numero')->values()->map(fn (Resultat $r): array => [
                'periode_id' => $r->calcul->periode_id, 'libelle' => $r->calcul->periode->libelle, ...$this->autre($r, $eleve),
            ])->all(),
            'annuelle' => $annuels->isEmpty() ? null : $this->autre($annuels->first(), $eleve),
            'suivi' => ['valeurs' => $suivi->valeurs ?? [], 'distinctions' => $suivi->distinctions ?? []],
            'observation' => $appreciations->firstWhere('matiere_id', null)?->texte,
            'decision' => $decision === null ? null : implode(' — ', array_filter([$decision->choix->libelle, trim("{$decision->niveauVise?->libelle} {$decision->serieVisee?->libelle}")])),
        ];
    }

    /**
     * @param  Collection<int, ResultatMatiere>  $lignes
     * @param  array<int, string>  $appreciations
     * @return list<array<string, mixed>>
     */
    private function groupes(Collection $lignes, Eleve $eleve, array $appreciations): array
    {
        $groupes = [];
        $restantes = $lignes;

        foreach ($this->mise['groupes'] as $groupe) {
            [$siennes, $restantes] = $restantes->partition(fn (ResultatMatiere $m): bool => in_array($m->matiere_id, $groupe['matieres'], true));
            $groupes[] = [$groupe['libelle'], $siennes];
        }

        // Une matière sans groupe s'affiche quand même : rien ne disparaît du bulletin.
        $groupes[] = [null, $restantes];

        return array_values(array_map(fn (array $g): array => [
            'libelle' => $g[0],
            'lignes' => $g[1]->values()->map(fn (ResultatMatiere $m): array => $this->ligne($m, $eleve, $appreciations[$m->matiere_id] ?? null))->all(),
            'total' => $g[0] === null ? null : $this->totaux($g[1]),
        ], array_filter($groupes, fn (array $g): bool => $g[1]->isNotEmpty())));
    }

    /** @return array<string, mixed> */
    private function ligne(ResultatMatiere $m, Eleve $eleve, ?string $appreciation): array
    {
        $rang = $this->rangsMatieres[$m->id] ?? null;

        return [
            'matiere' => $m->matiere->libelle,
            'notes' => $m->notes->filter(fn (NoteRetenue $n): bool => $n->retenue && $n->epreuve->examen->nature === NatureExamen::Classe)
                ->sortBy(fn (NoteRetenue $n): array => [$n->epreuve->date, $n->epreuve_id])->values()->map($this->note(...))->all(),
            'moyenne_classe' => $this->arrondi($m->moyenne_classe),
            'composition' => $this->arrondi($m->moyenne_composition),
            'moyenne' => $this->officiel($m->moyenne_officielle),
            'coefficient' => (string) Nombre::simple($m->coefficient),
            'total' => $m->moyenne_exacte === null ? null : $this->arrondi(BigRational::of($m->moyenne_exacte)->multipliedBy($m->coefficient)),
            'rang' => $rang === null ? null : self::rang($eleve, ...$rang),
            'professeur' => $this->professeurs[$m->matiere_id] ?? null,
            'appreciation' => $appreciation ?? ($this->mise['appreciation_automatique'] ? $this->mention($m->moyenne_officielle) : null),
        ];
    }

    /** Une note garde son barème s'il diffère de celui du bulletin (RB-NOT-002). */
    private function note(NoteRetenue $n): string
    {
        return match (true) {
            $n->valeur === null => 'Abs.',
            BigDecimal::of($n->note_maximale)->isEqualTo($this->calcul->base_commune) => (string) Nombre::simple($n->valeur),
            default => Nombre::simple($n->valeur).'/'.Nombre::simple($n->note_maximale),
        };
    }

    /**
     * Additionnés sur les valeurs exactes, arrondis à la fin (RB-CAL-008).
     *
     * @param  Collection<int, ResultatMatiere>  $lignes
     * @return array{moyenne: ?string, coefficient: string, total: string}
     */
    private function totaux(Collection $lignes): array
    {
        $comptees = $lignes->whereNotNull('moyenne_exacte');
        $coefficients = $comptees->reduce(fn (BigRational $s, ResultatMatiere $m): BigRational => $s->plus($m->coefficient), BigRational::zero());
        $total = $comptees->reduce(fn (BigRational $s, ResultatMatiere $m): BigRational => $s->plus(BigRational::of($m->moyenne_exacte)->multipliedBy($m->coefficient)), BigRational::zero());

        return [
            'moyenne' => $coefficients->isZero() ? null : $this->arrondi($total->dividedBy($coefficients)),
            'coefficient' => (string) Nombre::simple($coefficients->toScale(2)->toString()),
            'total' => $this->arrondi($total),
        ];
    }

    /** @return array{moyenne: ?string, rang: ?string} */
    private function autre(Resultat $resultat, Eleve $eleve): array
    {
        return ['moyenne' => $this->officiel($resultat->moyenne_officielle, $resultat->calcul), 'rang' => $this->rangGeneral($resultat, $eleve)];
    }

    private function rangGeneral(Resultat $resultat, Eleve $eleve): ?string
    {
        $calcul = $resultat->calcul_id === $this->calcul->id ? $this->calcul : $resultat->calcul;
        $this->rangsGeneraux[$calcul->id] ??= $this->ranger($calcul, Resultat::query()->where('calcul_id', $calcul->id)->pluck('moyenne_officielle', 'id'));
        $rang = $this->rangsGeneraux[$calcul->id][$resultat->id] ?? null;

        return $rang === null ? null : self::rang($eleve, ...$rang);
    }

    /**
     * Mêmes règles que les classements, dans la classe et sur ces résultats seulement (RB-DOC-002).
     *
     * @param  Collection<int, ?string>  $valeurs
     * @return array<int, array{int, bool}>
     */
    private function ranger(Calcul $calcul, Collection $valeurs): array
    {
        // Un départage que la plateforme ne sait pas calculer donnerait un rang faux (RB-CAL-014).
        if ($calcul->parametresCalcul->criteresDepartage()->exists()) {
            return [];
        }

        $rangs = array_filter(Rangement::ranger($valeurs->map(fn (?string $v, int $id): Candidat => new Candidat($id, $v))->values()->all(), $calcul->parametresCalcul->numerotation_ex_aequo));
        $fois = array_count_values($rangs);

        return array_map(fn (int $rang): array => [$rang, $fois[$rang] > 1], $rangs);
    }

    private static function rang(Eleve $eleve, int $rang, bool $exAequo): string
    {
        $suffixe = $rang > 1 ? 'e' : ($eleve->sexe?->value === 'F' ? 're' : 'er');

        return $rang.$suffixe.($exAequo ? ' ex' : '');
    }

    /**
     * @param  Collection<int, Resultat>  $resultats
     * @return array<string, ?string>
     */
    private function statistiques(Collection $resultats): array
    {
        $notes = $resultats->whereNotNull('moyenne_officielle');
        $parametres = $this->calcul->parametresCalcul;
        $moyenne = Statistiques::resumer($notes->map(fn (Resultat $r): array => ['exacte' => $r->moyenne_exacte, 'officielle' => $r->moyenne_officielle, 'base' => $this->calcul->base_commune])->values()->all(),
            $this->calcul->base_commune, null, [], $parametres->mode_presentation, $parametres->nombre_decimales)['moyenne'];
        $tries = $notes->pluck('moyenne_officielle')->sort(fn (string $a, string $b): int => BigDecimal::of($a)->compareTo($b))->values();

        return ['forte' => $this->officiel($tries->last()), 'moyenne' => $moyenne === null ? null : str_replace('.', ',', $moyenne), 'faible' => $this->officiel($tries->first())];
    }

    /** @return array<int, string> par matière, en poste à la fin de la période */
    private function professeurs(Periode $periode): array
    {
        return Affectation::query()->actives($periode->date_fin->isAfter(today()) ? today() : $periode->date_fin)
            ->where('classe_annuelle_id', $this->calcul->classe_annuelle_id)->with('enseignant')->orderBy('debut')->orderBy('id')->get()
            ->mapWithKeys(fn (Affectation $a): array => [$a->matiere_id => self::nom($a->enseignant)])->all();
    }

    private static function nom(?Enseignant $enseignant): ?string
    {
        return $enseignant === null ? null : trim(mb_strtoupper($enseignant->nom).' '.$enseignant->prenoms);
    }

    private function mention(?string $moyenne): ?string
    {
        return $moyenne === null ? null : MiseEnPage::mention($this->mise, BigRational::of($moyenne)->multipliedBy(20)->dividedBy($this->calcul->base_commune)->toScale(4, RoundingMode::Down));
    }

    private function officiel(?string $valeur, ?Calcul $calcul = null): ?string
    {
        return $valeur === null ? null : (string) Nombre::officiel($valeur, ($calcul ?? $this->calcul)->parametresCalcul->nombre_decimales);
    }

    private function arrondi(BigRational|string|null $exacte): ?string
    {
        $parametres = $this->calcul->parametresCalcul;

        return $exacte === null ? null : str_replace('.', ',', Moyenne::officielle(BigRational::of($exacte), $parametres->mode_presentation, $parametres->nombre_decimales));
    }
}
