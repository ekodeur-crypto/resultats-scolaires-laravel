<?php

namespace App\Actions\Concerns;

use App\Enums\StatutClasse;
use App\Enums\StatutExamen;
use App\Models\Bareme;
use App\Models\ClasseAnnuelle;
use App\Models\Epreuve;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\ExamenClasse;
use App\Models\ExamenMatiere;
use App\Models\MatiereEnseignee;
use App\Models\ParametresCalcul;
use App\Models\ParametresNotation;
use App\Models\Periode;
use App\Models\TypeExamen;
use App\Models\User;
use App\Support\Pedagogie\ProgrammeClasse;
use Illuminate\Support\Collection;

/** Copie la configuration en vigueur dans un examen (CF-001 § 4.4, F-EXA-006, RB-PED-005). */
trait ConstruitExamen
{
    use ModifieExamen;

    private const DECIMAL = ['string', 'regex:/^\d{1,3}([.,]\d{1,2})?$/D', 'not_regex:/^0+([.,]0+)?$/D'];

    /**
     * À appeler dans dansAnnee().
     *
     * @param  array<string, mixed>  $donnees  intitulé, dates, coefficient et règle de rattrapage déjà validés ; nature : celle du type si elle manque
     * @param  Collection<int, ClasseAnnuelle>  $classes
     * @param  list<int>|null  $matieres  matières retenues ; null : tout le programme de chaque classe
     */
    private function construire(User $auteur, Periode $periode, TypeExamen $type, array $donnees, Collection $classes, ?array $matieres): Examen
    {
        if (! $type->actif) {
            $this->refuser('type', 'Ce type d’examen est désactivé.');
        }

        $notation = ParametresNotation::query()->where('est_courante', true)->first()
            ?? $this->refuser('notation', 'Définissez d’abord les règles de notation de l’établissement.');
        $this->exigerDatesDansPeriode($periode, $donnees['date_debut'], $donnees['date_fin']);

        $rang = Examen::query()->where(['periode_id' => $periode->id, 'type_examen_id' => $type->id])->count() + 1;

        $examen = new Examen([
            'annee_scolaire_id' => $periode->annee_scolaire_id,
            'periode_id' => $periode->id,
            'type_examen_id' => $type->id,
            'code' => sprintf('%s-%s%d-%02d', $type->code, strtoupper($periode->type->value[0]), $periode->numero, $rang),
            'nature' => $type->nature,
            'statut' => StatutExamen::Brouillon,
            'parametres_notation_id' => $notation->id,
            'parametres_calcul_id' => ParametresCalcul::query()->where('est_courante', true)->value('id'),
            ...$notation->only(['base_commune', 'regle_absence_justifiee', 'regle_absence_injustifiee', 'regle_dispense', 'regle_non_evalue', 'note_hors_bareme']),
        ]);
        $this->enregistrer($auteur, $examen, $donnees, 'examens.creer');

        foreach ($classes as $classe) {
            $this->ajouterClasse($auteur, $examen, $classe, $matieres, 'examens.creer');
        }

        if (! $examen->matieres()->exists()) {
            $this->refuser('matieres', 'Aucune matière n’est enseignée dans ces classes.');
        }

        $this->tracer($auteur, $examen, 'examens.creer', null);

        return $examen;
    }

    /** @param  list<int>|null  $matieres */
    private function ajouterClasse(User $auteur, Examen $examen, ClasseAnnuelle $classe, ?array $matieres, string $permission, ?string $motif = null): void
    {
        if ($classe->annee_scolaire_id !== $examen->annee_scolaire_id || $classe->statut !== StatutClasse::Ouverte) {
            $this->refuser('classes', "La classe {$classe->libelle} n’est pas ouverte cette année.");
        }

        $cle = ['examen_id' => $examen->id, 'classe_annuelle_id' => $classe->id];
        $ligne = ExamenClasse::query()->where($cle)->first() ?? new ExamenClasse([...$cle, 'annee_scolaire_id' => $examen->annee_scolaire_id]);
        $this->changer($auteur, $ligne, ['active' => true], $permission, $motif, ['active']);

        foreach (ProgrammeClasse::matieres($classe) as $enseignee) {
            if (($matieres !== null && ! in_array($enseignee->matiere_id, $matieres, true))
                || ExamenMatiere::query()->where([...$cle, 'matiere_id' => $enseignee->matiere_id])->exists()) {
                continue;
            }

            $this->changer($auteur, new ExamenMatiere([...$cle, 'matiere_id' => $enseignee->matiere_id]), [
                'coefficient' => ProgrammeClasse::coefficient($classe, $enseignee->matiere, $examen->date_debut),
                'obligatoire' => $enseignee->obligatoire,
                'active' => true,
            ], $permission, $motif, ['coefficient']);
        }
    }

    /** @param  list<int>  $classes */
    private function controlerClasses(Epreuve $epreuve, array $classes): void
    {
        $prevues = ExamenMatiere::query()->where(['examen_id' => $epreuve->examen_id, 'matiere_id' => $epreuve->matiere_id, 'active' => true])
            ->whereIn('classe_annuelle_id', ExamenClasse::query()->where(['examen_id' => $epreuve->examen_id, 'active' => true])->select('classe_annuelle_id'))
            ->pluck('classe_annuelle_id')->all();

        if ($classes === [] || array_diff($classes, $prevues) !== []) {
            $this->refuser('classes', 'Choisissez des classes qui ont cette matière dans l’examen.');
        }
    }

    /**
     * Associe l'épreuve à ces classes ; les autres sont retirées sans être effacées.
     *
     * @param  list<int>  $classes
     */
    private function placerClasses(User $auteur, Epreuve $epreuve, array $classes, string $permission, ?string $motif = null): void
    {
        $lignes = $epreuve->classes()->get()->keyBy('classe_annuelle_id');

        foreach ($classes as $id) {
            $ligne = $lignes[$id] ?? new EpreuveClasse([...$epreuve->only(['examen_id', 'matiere_id']), 'epreuve_id' => $epreuve->id, 'classe_annuelle_id' => $id]);
            $this->changer($auteur, $ligne, ['active' => true], $permission, $motif, ['active']);
        }

        foreach ($lignes->whereNotIn('classe_annuelle_id', $classes) as $ligne) {
            $this->changer($auteur, $ligne, ['active' => false], $permission, $motif, ['active']);
        }
    }

    /**
     * Barème choisi, ou celui de la matière s'il est le même pour toutes les classes.
     *
     * @param  list<int>  $classes
     * @return array<string, mixed> valeurs copiées dans l'épreuve (RB-NOT-002)
     */
    private function bareme(?int $id, int $matiereId, array $classes): array
    {
        if ($id === null) {
            $baremes = ClasseAnnuelle::query()->findMany($classes)
                ->map(fn (ClasseAnnuelle $c): ?int => ProgrammeClasse::matieres($c)->first(fn (MatiereEnseignee $m): bool => $m->matiere_id === $matiereId)?->bareme_id)
                ->unique();
            $id = $baremes->count() === 1 ? $baremes->first() : null;
        }

        $bareme = $id === null ? null : Bareme::query()->find($id);

        if ($bareme === null || ! $bareme->actif) {
            $this->refuser('bareme_id', 'Choisissez un barème en service.');
        }

        return ['bareme_id' => $bareme->id, ...$bareme->only(['note_minimale', 'note_maximale', 'pas'])];
    }

    private function exigerDatesDansPeriode(Periode $periode, string $debut, string $fin): void
    {
        if ($debut < $periode->date_debut->toDateString() || $fin > $periode->date_fin->toDateString()) {
            $this->refuser('date_debut', "Ces dates sortent de la période « {$periode->libelle} ».");
        }
    }

    /** @param  array<string, mixed>  $valides */
    private static function decimales(array $valides, string ...$champs): array
    {
        foreach ($champs as $champ) {
            if (isset($valides[$champ])) {
                $valides[$champ] = str_replace(',', '.', $valides[$champ]);
            }
        }

        return $valides;
    }
}
