<?php

namespace App\Actions\AnneesScolaires;

use App\Actions\Concerns\ModifieAnnee;
use App\Enums\StatutAnnee;
use App\Enums\StatutClasse;
use App\Enums\StatutReprise;
use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\MatiereEnseignee;
use App\Models\RepriseConfiguration;
use App\Models\User;
use App\Support\Audit\Journal;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Collection;

/**
 * Copie les éléments choisis dans la nouvelle année (F-ANN-002, REC-004). Ce sont de nouvelles lignes : les changer ne
 * touche pas l'année d'origine (RB-ANN-002). Ce qui existe déjà dans la nouvelle année est gardé tel quel. Aucun élève
 * n'est repris (RB-ANN-004).
 */
final class ValiderReprise
{
    use ModifieAnnee;

    public function executer(User $auteur, RepriseConfiguration $reprise): RepriseConfiguration
    {
        Autorisation::exigerPartout($auteur, 'annees.reprendre');

        return $this->dansAnnee($reprise->cible_id, function (AnneeScolaire $cible) use ($auteur, $reprise): RepriseConfiguration {
            $reprise = RepriseConfiguration::query()->lockForUpdate()->findOrFail($reprise->id);

            if ($reprise->statut !== StatutReprise::Preparee || $cible->statut !== StatutAnnee::EnPreparation) {
                $this->refuser('reprise', 'Cette reprise ne peut plus être validée.');
            }

            $elements = $reprise->elements;
            $classes = ClasseAnnuelle::query()->with(['classe.niveau', 'classe.serie'])->findMany($elements['classes']);
            $matieres = MatiereEnseignee::query()->with(['matiere', 'niveau', 'serie', 'bareme', 'classeAnnuelle'])->findMany($elements['matieres']);
            $this->refuserInactifs($classes, $matieres);

            $bilan = [
                'classes' => $this->copierClasses($classes, $cible),
                ...$this->copierMatieres($matieres, $cible, $elements['coefficients']),
            ];

            $reprise->update(['statut' => StatutReprise::Validee, 'validee_le' => now()]);
            Journal::operation('annees.valider_reprise', "annee_scolaire:{$cible->id}", $auteur, nouvelle: $bilan);

            return $reprise;
        });
    }

    /**
     * RB-ANN-003 : le catalogue a pu changer depuis l'année d'origine.
     *
     * @param  Collection<int, ClasseAnnuelle>  $classes
     * @param  Collection<int, MatiereEnseignee>  $matieres
     */
    private function refuserInactifs(Collection $classes, Collection $matieres): void
    {
        $inactifs = collect()
            ->merge($classes->flatMap(fn (ClasseAnnuelle $c) => [$c->classe, $c->classe->niveau, $c->classe->serie]))
            ->merge($matieres->flatMap(fn (MatiereEnseignee $m) => [$m->matiere, $m->niveau, $m->serie, $m->bareme]))
            ->filter(fn ($element): bool => $element !== null && ! $element->actif)
            ->map(fn ($element): string => $element->nom ?? $element->libelle)
            ->unique();

        if ($inactifs->isNotEmpty()) {
            $this->refuser('reprise', 'Désactivés dans le catalogue : '.$inactifs->implode(', ').'. Réactivez-les ou refaites la reprise sans eux.');
        }
    }

    /** @param  Collection<int, ClasseAnnuelle>  $classes */
    private function copierClasses(Collection $classes, AnneeScolaire $cible): int
    {
        $deja = $cible->classesAnnuelles()->pluck('classe_id');
        $nouvelles = $classes->whereNotIn('classe_id', $deja);

        foreach ($nouvelles as $classe) {
            // Niveau et série viennent du catalogue d'aujourd'hui. Le titulaire se choisit chaque année.
            $cible->classesAnnuelles()->create([
                'classe_id' => $classe->classe_id,
                'niveau_id' => $classe->classe->niveau_id,
                'serie_id' => $classe->classe->serie_id,
                'libelle' => $classe->libelle,
                'effectif_maximum' => $classe->effectif_maximum,
                'statut' => StatutClasse::Ouverte,
            ]);
        }

        return $nouvelles->count();
    }

    /**
     * @param  Collection<int, MatiereEnseignee>  $matieres
     * @return array{matieres: int, coefficients: int}
     */
    private function copierMatieres(Collection $matieres, AnneeScolaire $cible, bool $avecCoefficients): array
    {
        $classes = $cible->classesAnnuelles()->pluck('id', 'classe_id');
        $bilan = ['matieres' => 0, 'coefficients' => 0];

        foreach ($matieres as $matiere) {
            $classeId = null;

            if ($matiere->classeAnnuelle !== null) {
                $classeId = $classes[$matiere->classeAnnuelle->classe_id]
                    ?? $this->refuser('reprise', "« {$matiere->matiere->libelle} » dépend de la classe {$matiere->classeAnnuelle->libelle}, qui n’est pas reprise.");
            }

            $contexte = [
                'matiere_id' => $matiere->matiere_id,
                'classe_annuelle_id' => $classeId,
                'niveau_id' => $matiere->niveau_id,
                'serie_id' => $matiere->serie_id,
            ];

            if ($cible->matieresEnseignees()->where($contexte)->exists()) {
                continue;
            }

            $copie = $cible->matieresEnseignees()->create($contexte + $matiere->only(['bareme_id', 'obligatoire', 'ordre_affichage']));
            $bilan['matieres']++;

            // Le dernier coefficient de l'année d'origine devient celui du premier jour de la nouvelle.
            $dernier = $avecCoefficients ? $matiere->coefficients()->orderByDesc('applicable_du')->first() : null;

            if ($dernier !== null) {
                $copie->coefficients()->create(['valeur' => $dernier->valeur, 'applicable_du' => $cible->date_debut]);
                $bilan['coefficients']++;
            }
        }

        return $bilan;
    }
}
