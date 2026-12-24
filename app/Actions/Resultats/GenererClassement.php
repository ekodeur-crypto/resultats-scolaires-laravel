<?php

namespace App\Actions\Resultats;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\ModifieAnnee;
use App\Calcul\Candidat;
use App\Calcul\Classement as Rangement;
use App\Enums\PerimetreClassement;
use App\Enums\StatutExamen;
use App\Models\AnneeScolaire;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Classement;
use App\Models\Examen;
use App\Models\ExamenClasse;
use App\Models\Matiere;
use App\Models\Periode;
use App\Models\Rang;
use App\Models\Resultat;
use App\Models\ResultatMatiere;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Support\Collection;

/** Classe les élèves sur leur moyenne officielle validée. Un nouveau classement n'efface pas l'ancien (F-CAL-006, F-CAL-007, RB-CAL-013 à 015, REC-017). */
final class GenererClassement
{
    use EnregistreAvecAudit, ModifieAnnee;

    /**
     * @param  ClasseAnnuelle  $classe  la classe à ranger, ou une classe du niveau ou de la série
     * @param  ?Matiere  $matiere  null : moyenne générale
     */
    public function executer(User $auteur, Examen|Periode|AnneeScolaire $source, PerimetreClassement $perimetre, ClasseAnnuelle $classe, ?Matiere $matiere = null): Classement
    {
        Autorisation::exiger($auteur, 'resultats.generer_classements', $classe);
        $cible = SourceCalcul::de($source);
        $classes = $this->classes($cible, $perimetre, $classe);
        $classes->each(fn (ClasseAnnuelle $c) => Autorisation::exiger($auteur, 'resultats.generer_classements', $c));

        return $this->dansAnnee($cible->anneeId, function () use ($auteur, $cible, $perimetre, $classe, $classes, $matiere): Classement {
            $calculs = $this->calculs($cible, $classes);
            $parametres = $calculs->last()->parametresCalcul;

            // Les critères sont écrits en texte libre : les ignorer en silence donnerait un rang faux (RB-CAL-014).
            if ($parametres->criteresDepartage()->exists()) {
                $this->refuser('criteres', 'Les critères de départage ne se calculent pas encore : retirez-les des règles de calcul.');
            }

            // Un élève compté deux fois après un changement de classe garde son dernier résultat.
            $resultats = Resultat::query()->whereIn('calcul_id', $calculs->modelKeys())->orderBy('id')->get()->keyBy('inscription_id');
            $valeurs = $matiere === null
                ? $resultats->mapWithKeys(fn (Resultat $r): array => [$r->id => $r->moyenne_officielle])
                : ResultatMatiere::query()->where('matiere_id', $matiere->id)->whereIn('resultat_id', $resultats->modelKeys())->pluck('moyenne_officielle', 'resultat_id');

            if ($valeurs->isEmpty()) {
                $this->refuser('matiere', 'Aucun élève n’a de résultat dans cette matière.');
            }

            $rangs = Rangement::ranger($valeurs->map(fn (?string $v, int $id): Candidat => new Candidat($id, $v))->values()->all(), $parametres->numerotation_ex_aequo);

            $cle = [
                ...$cible->cle(), 'perimetre' => $perimetre, 'niveau_id' => $classe->niveau_id, 'matiere_id' => $matiere?->id,
                'classe_annuelle_id' => $perimetre === PerimetreClassement::Classe ? $classe->id : null,
                'serie_id' => $perimetre === PerimetreClassement::Serie ? $classe->serie_id : null,
            ];
            $classement = new Classement([...$cle, 'version' => (int) Classement::query()->where($cle)->max('version') + 1]);
            $this->enregistrer($auteur, $classement, [
                'effectif' => count(array_filter($rangs)), 'parametres_calcul_id' => $parametres->id, 'genere_par_id' => $auteur->id, 'genere_le' => now(),
            ], 'resultats.generer_classements');

            $valeurs->map(fn (?string $valeur, int $id): array => [
                'classement_id' => $classement->id, 'resultat_id' => $id, 'valeur' => $valeur, 'rang' => $rangs[$id], 'created_at' => now(), 'updated_at' => now(),
            ])->chunk(200)->each(fn (Collection $lot) => Rang::query()->insert($lot->values()->all()));

            return $classement;
        });
    }

    /** @return Collection<int, ClasseAnnuelle> classes comparées, qui ont un examen ouvert ou clos */
    private function classes(SourceCalcul $cible, PerimetreClassement $perimetre, ClasseAnnuelle $classe): Collection
    {
        if ($perimetre === PerimetreClassement::Serie && $classe->serie_id === null) {
            $this->refuser('perimetre', 'Cette classe n’a pas de série.');
        }

        $classes = ClasseAnnuelle::query()->where('annee_scolaire_id', $cible->anneeId)->where(match ($perimetre) {
            PerimetreClassement::Classe => ['id' => $classe->id],
            PerimetreClassement::Niveau => ['niveau_id' => $classe->niveau_id],
            PerimetreClassement::Serie => ['niveau_id' => $classe->niveau_id, 'serie_id' => $classe->serie_id],
        })->whereIn('id', ExamenClasse::query()->where('active', true)
            ->whereIn('examen_id', $cible->examens()->whereIn('statut', [StatutExamen::Ouvert, StatutExamen::Clos])->select('id'))->select('classe_annuelle_id'))
            ->orderBy('libelle')->get();

        return $classes->isNotEmpty() ? $classes : $this->refuser('classe', 'Aucun examen à classer ici.');
    }

    /**
     * @param  Collection<int, ClasseAnnuelle>  $classes
     * @return Collection<int, Calcul>
     */
    private function calculs(SourceCalcul $cible, Collection $classes): Collection
    {
        $calculs = $classes->toBase()->mapWithKeys(fn (ClasseAnnuelle $c): array => [$c->libelle => $cible->officiel($c)]);
        $manquants = $calculs->filter(fn (?Calcul $c): bool => $c === null)->keys();

        if ($manquants->isNotEmpty()) {
            $this->refuser('calcul', "Résultats à valider d’abord : {$manquants->implode(', ')}.");
        }

        $reglages = fn (Calcul $c): array => [$c->base_commune, $c->parametresCalcul->only(['methode_moyenne_matiere', 'methode_moyenne_generale', 'mode_presentation', 'nombre_decimales', 'numerotation_ex_aequo', 'poids_periodes', 'poids_classe', 'poids_composition'])];

        if ($calculs->contains(fn (Calcul $c): bool => $reglages($c) != $reglages($calculs->first()))) {
            $this->refuser('calcul', 'Ces classes n’ont pas été calculées avec les mêmes règles : refaites les plus anciennes.');
        }

        return Calcul::query()->with('parametresCalcul')->findMany($calculs->pluck('id'))->sortBy('id')->values();
    }
}
