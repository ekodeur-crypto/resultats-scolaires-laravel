<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ConstruitExamen;
use App\Enums\StatutClasse;
use App\Models\ClasseAnnuelle;
use App\Models\Epreuve;
use App\Models\Examen;
use App\Models\ExamenMatiere;
use App\Models\Periode;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Repart d’un ancien examen, dans la même année ou une autre (F-ANN-002). Coefficients et barèmes sont ceux d’aujourd’hui ; les dates des épreuves restent à fixer. */
final class DupliquerExamen
{
    use ConstruitExamen;

    /** @param  array{intitule: string, date_debut: string, date_fin: string}  $donnees */
    public function executer(User $auteur, Examen $source, Periode $periode, array $donnees): Examen
    {
        Autorisation::exiger($auteur, 'examens.consulter', $source);
        Autorisation::exiger($auteur, 'examens.creer');

        $valides = Validator::make($donnees, [
            'intitule' => ['required', 'string', 'max:120'],
            'date_debut' => ['required', 'date_format:Y-m-d'],
            'date_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
        ], attributes: ['intitule' => 'intitulé'])->validate();

        // La même classe du catalogue, telle qu'elle est ouverte dans l'année visée.
        $anciennes = $source->classes()->where('active', true)->with('classeAnnuelle')->get()->pluck('classeAnnuelle');
        $nouvelles = ClasseAnnuelle::query()->where(['annee_scolaire_id' => $periode->annee_scolaire_id, 'statut' => StatutClasse::Ouverte])
            ->whereIn('classe_id', $anciennes->pluck('classe_id'))->get()->keyBy('classe_id');
        $absentes = $anciennes->whereNotIn('classe_id', $nouvelles->keys());

        if ($absentes->isNotEmpty()) {
            $this->refuser('classes', 'Classes non ouvertes cette année : '.$absentes->pluck('libelle')->implode(', ').'.');
        }

        $nouvelles->each(fn (ClasseAnnuelle $c) => Autorisation::exiger($auteur, 'examens.creer', $c));

        return $this->dansAnnee($periode->annee_scolaire_id, function () use ($auteur, $source, $periode, $valides, $anciennes, $nouvelles): Examen {
            $matieres = $source->matieres()->where('active', true)->distinct()->pluck('matiere_id')->all();
            $examen = $this->construire($auteur, $periode->refresh(), $source->type, $valides + $source->only(['nature', 'coefficient', 'regle_rattrapage']), $nouvelles->values(), $matieres);
            $correspondance = $anciennes->mapWithKeys(fn (ClasseAnnuelle $c): array => [$c->id => $nouvelles[$c->classe_id]->id]);

            $epreuves = $source->epreuves()->where('active', true)->whereNull('epreuve_initiale_id')->with(['classes' => fn ($q) => $q->where('active', true)])->orderBy('id')->get();

            foreach ($epreuves as $modele) {
                $prevues = ExamenMatiere::query()->where(['examen_id' => $examen->id, 'matiere_id' => $modele->matiere_id])->pluck('classe_annuelle_id');
                $classes = $modele->classes->map(fn ($c) => $correspondance[$c->classe_annuelle_id] ?? null)->intersect($prevues)->values()->all();

                if ($classes === []) {
                    continue;
                }

                $epreuve = new Epreuve(['examen_id' => $examen->id, 'matiere_id' => $modele->matiere_id]);
                $this->enregistrer($auteur, $epreuve, [
                    ...$modele->only(['libelle', 'nature', 'duree_minutes', 'consignes', 'poids']),
                    ...$this->bareme($modele->bareme_id, $modele->matiere_id, $classes),
                ], 'examens.creer');
                $this->placerClasses($auteur, $epreuve, $classes, 'examens.creer');
            }

            return $examen;
        });
    }
}
