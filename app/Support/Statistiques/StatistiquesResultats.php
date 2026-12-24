<?php

namespace App\Support\Statistiques;

use App\Calcul\Statistiques;
use App\Enums\EtatResultat;
use App\Enums\ModePresentation;
use App\Enums\StatutCalcul;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Examen;
use App\Models\Matiere;
use App\Models\ParametresCalcul;
use App\Models\Periode;
use App\Models\ReglageStatistiques;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Statistiques des résultats, lues à chaque affichage dans les calculs validés (F-STA-002, RB-STA-001, RB-STA-002, RB-STA-004).
 * Elles décrivent une classe ou une matière, jamais un enseignant (RB-STA-005).
 */
final class StatistiquesResultats
{
    /**
     * Établissement (sans classe), ou une classe. Le détail par matière se limite à ce que ce compte peut lire.
     *
     * @return array<string, mixed> perimetre, chiffres de Statistiques::resumer(), et matieres
     */
    public static function lire(User $lecteur, Examen|Periode|AnneeScolaire $source, ?ClasseAnnuelle $classe = null): array
    {
        $choix = SourceCalcul::de($source);
        $classe === null
            ? Autorisation::exigerPartout($lecteur, 'statistiques.consulter_etablissement')
            : Autorisation::exiger($lecteur, 'statistiques.consulter_classe', $classe);
        $officiels = fn (Builder $q): Builder => $q->where([...$choix->cle(), 'statut' => StatutCalcul::Valide])
            ->when($classe, fn (Builder $c) => $c->where('classe_annuelle_id', $classe->id));

        $lignes = Resultat::query()->whereHas('calcul', $officiels)->with('calcul:id,classe_annuelle_id,base_commune')->get();
        // Le droit sur l'établissement donne aussi ses matières ; sinon, seulement celles de ce compte.
        $matieres = ResultatMatiere::query()->whereHas('resultat.calcul', $officiels)->with(['resultat.calcul:id,base_commune', 'matiere:id,libelle']);
        $matieres = $classe === null ? $matieres : Autorisation::limiter($matieres, $lecteur, 'statistiques.consulter_matiere');

        return [
            'perimetre' => self::perimetre($choix, $source, $lignes, $classe),
            ...self::resumer($lignes, fn (Resultat $r): string => $r->calcul->base_commune),
            'matieres' => $matieres->get()->groupBy('matiere_id')->map(fn (Collection $m): array => [
                'matiere' => $m->first()->matiere->libelle, ...self::resumer($m, fn (ResultatMatiere $r): string => $r->resultat->calcul->base_commune),
            ])->sortBy('matiere')->values()->all(),
        ];
    }

    /**
     * Une matière, dans les classes que ce compte peut lire.
     *
     * @return array<string, mixed> matiere, classes (une ligne par classe) et chiffres de l'ensemble
     */
    public static function matiere(User $lecteur, Examen|Periode|AnneeScolaire $source, Matiere $matiere): array
    {
        Autorisation::exiger($lecteur, 'statistiques.consulter_matiere');
        $choix = SourceCalcul::de($source);
        $lignes = Autorisation::limiter(ResultatMatiere::query(), $lecteur, 'statistiques.consulter_matiere')->where('matiere_id', $matiere->id)
            ->whereHas('resultat.calcul', fn (Builder $q) => $q->where([...$choix->cle(), 'statut' => StatutCalcul::Valide]))
            ->with(['resultat.calcul.classeAnnuelle:id,libelle'])->get();

        if ($lignes->isEmpty() && ! Autorisation::peutPartout($lecteur, 'statistiques.consulter_matiere')) {
            // Même réponse que la matière existe ailleurs ou non (SEC-003).
            throw new AuthorizationException('Vous n’avez pas ce droit ici.');
        }

        $base = fn (ResultatMatiere $r): string => $r->resultat->calcul->base_commune;

        return [
            'matiere' => $matiere->libelle, 'source' => self::nom($source), ...self::resumer($lignes, $base),
            'classes' => $lignes->groupBy(fn (ResultatMatiere $r): string => $r->resultat->calcul->classeAnnuelle->libelle)
                ->map(fn (Collection $l, string $nom): array => ['classe' => $nom, ...self::resumer($l, $base)])->sortBy('classe')->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, Resultat>  $lignes
     * @return array{source: string, classes: list<string>, non_validees: list<string>, sans_moyenne: int}
     */
    private static function perimetre(SourceCalcul $choix, Examen|Periode|AnneeScolaire $source, Collection $lignes, ?ClasseAnnuelle $classe): array
    {
        $comptees = $lignes->pluck('calcul.classe_annuelle_id')->unique();
        $classes = ClasseAnnuelle::query()->where('annee_scolaire_id', $choix->anneeId)->when($classe, fn (Builder $q) => $q->whereKey($classe->id))
            // Un examen ne concerne pas forcément toute l'école.
            ->when($source instanceof Examen, fn (Builder $q) => $q->whereIn('id', $source->classes()->where('active', true)->select('classe_annuelle_id')))
            ->where(fn (Builder $q) => $q->whereIn('id', $comptees)->orWhereHas('inscriptions', fn (Builder $i) => $i->where('statut', StatutInscription::Validee)))
            ->orderBy('libelle')->get(['id', 'libelle']);
        [$oui, $non] = $classes->partition(fn (ClasseAnnuelle $c): bool => $comptees->contains($c->id));

        return [
            'source' => self::nom($source),
            'classes' => $oui->pluck('libelle')->values()->all(),
            'non_validees' => $non->pluck('libelle')->values()->all(),
            'sans_moyenne' => $lignes->where('etat', '!=', EtatResultat::Complet)->count(),
        ];
    }

    /**
     * @param  Collection<int, Resultat|ResultatMatiere>  $lignes
     * @param  callable(Resultat|ResultatMatiere): string  $base
     * @return array<string, mixed>
     */
    private static function resumer(Collection $lignes, callable $base): array
    {
        $reglage = ReglageStatistiques::query()->where('est_courante', true)->first();
        $calcul = ParametresCalcul::query()->where('est_courante', true)->first();
        $valeurs = $lignes->whereNotNull('moyenne_officielle')->map(fn ($r): array => [
            'exacte' => $r->moyenne_exacte, 'officielle' => $r->moyenne_officielle, 'base' => $base($r),
        ])->values()->all();
        $commune = $reglage?->base ?? ($valeurs[0]['base'] ?? '20');

        return ['base' => $commune, ...Statistiques::resumer($valeurs, $commune, $reglage?->seuil_reussite, $reglage?->tranches ?? [],
            $calcul?->mode_presentation ?? ModePresentation::Arrondi, $calcul?->nombre_decimales ?? 2)];
    }

    private static function nom(Examen|Periode|AnneeScolaire $source): string
    {
        return $source instanceof Periode ? $source->libelle : $source->intitule;
    }
}
