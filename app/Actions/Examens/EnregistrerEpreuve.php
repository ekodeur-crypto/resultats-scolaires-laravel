<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ConstruitExamen;
use App\Enums\NatureEpreuve;
use App\Enums\StatutExamen;
use App\Models\Epreuve;
use App\Models\Examen;
use App\Models\ExamenMatiere;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Crée ou modifie une épreuve : matière, classes, date, barème et poids propres (F-EXA-003, RB-EXA-005, REC-011). */
final class EnregistrerEpreuve
{
    use ConstruitExamen;

    /**
     * Sans classes : toutes celles qui ont la matière. Sans barème : celui de la matière.
     *
     * @param  array{matiere_id?: int, classes?: list<int>, session_examen_id?: ?int, libelle?: string, nature?: string, date?: ?string, heure_debut?: ?string, duree_minutes?: ?int, consignes?: ?string, bareme_id?: int, poids?: string}  $donnees
     */
    public function executer(User $auteur, Examen $examen, array $donnees, ?Epreuve $epreuve = null, ?string $motif = null): Epreuve
    {
        $valides = Validator::make($donnees, [
            'matiere_id' => [$epreuve === null ? 'required' : 'prohibited', 'integer'],
            'classes' => ['sometimes', 'list', 'min:1'],
            'classes.*' => ['integer', 'distinct'],
            'session_examen_id' => ['sometimes', 'nullable', 'integer'],
            'libelle' => ['sometimes', 'required', 'string', 'max:120'],
            'nature' => ['sometimes', 'required', Rule::enum(NatureEpreuve::class)],
            'date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'heure_debut' => ['sometimes', 'nullable', 'date_format:H:i'],
            'duree_minutes' => ['sometimes', 'nullable', 'integer', 'between:1,1440'],
            'consignes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'bareme_id' => ['sometimes', 'required', 'integer'],
            'poids' => ['sometimes', 'required', ...self::DECIMAL],
        ], ['matiere_id.prohibited' => 'La matière d’une épreuve ne change pas : retirez-la et créez-en une autre.', 'poids.not_regex' => 'Un poids est supérieur à zéro.'])->validate();

        return $this->modifierExamen($auteur, $examen, 'examens.configurer_sessions', $motif, function (Examen $actuel) use ($auteur, $epreuve, $valides, $motif): Epreuve {
            $ligne = $epreuve === null
                ? new Epreuve(['examen_id' => $actuel->id, 'matiere_id' => $valides['matiere_id'], 'nature' => NatureEpreuve::Ecrit, 'poids' => '1', 'active' => true])
                : Epreuve::query()->where('examen_id', $actuel->id)->findOrFail($epreuve->id);

            if (! $ligne->active) {
                $this->refuser('epreuve', 'Cette épreuve est retirée de l’examen.');
            }

            if ($ligne->estRattrapage() && (isset($valides['classes']) || isset($valides['session_examen_id']))) {
                $this->refuser('classes', 'Un rattrapage garde ses élèves et n’a pas de session.');
            }

            $valides = $this->placerDansLeTemps($actuel, $ligne, self::decimales($valides, 'poids'));
            $classes = array_map(intval(...), $valides['classes'] ?? ($ligne->exists
                ? $ligne->classes()->where('active', true)->pluck('classe_annuelle_id')->all()
                : ExamenMatiere::query()->where(['examen_id' => $actuel->id, 'matiere_id' => $ligne->matiere_id, 'active' => true])
                    ->whereIn('classe_annuelle_id', $actuel->classes()->where('active', true)->select('classe_annuelle_id'))->pluck('classe_annuelle_id')->all()));

            if ($classes === []) {
                $this->refuser('matiere_id', 'Cette matière n’est pas prévue dans l’examen.');
            }

            if (! $ligne->estRattrapage()) {
                $this->controlerClasses($ligne, $classes);
            }

            if (! $ligne->exists || isset($valides['bareme_id'])) {
                $valides = [...$valides, ...$this->bareme(isset($valides['bareme_id']) ? (int) $valides['bareme_id'] : null, $ligne->matiere_id, $classes)];
            }

            if (! $ligne->exists) {
                $valides += ['libelle' => Matiere::query()->findOrFail($ligne->matiere_id)->libelle];
            }

            $this->protegerNotes($ligne, $valides);
            unset($valides['classes'], $valides['matiere_id']);
            $this->changer($auteur, $ligne, $valides, 'examens.configurer_sessions', $motif, ['bareme_id', 'note_minimale', 'note_maximale', 'pas', 'poids']);

            if (! $ligne->estRattrapage()) {
                $this->placerClasses($auteur, $ligne, $classes, 'examens.configurer_sessions', $motif);
            }

            return $ligne;
        });
    }

    /**
     * Une note reste dans le barème où elle a été saisie (RB-NOT-002).
     *
     * @param  array<string, mixed>  $valides
     */
    private function protegerNotes(Epreuve $epreuve, array $valides): void
    {
        $bareme = isset($valides['bareme_id']) && $valides['bareme_id'] !== $epreuve->bareme_id;
        $reportee = isset($valides['date']) && $valides['date'] > today()->toDateString();

        if (! $epreuve->exists || (! $bareme && ! $reportee)
            || ! Note::query()->whereNotNull('valeur')->whereRelation('presence.epreuveClasse', 'epreuve_id', $epreuve->id)->exists()) {
            return;
        }

        $this->refuser($bareme ? 'bareme_id' : 'date', 'Des notes sont déjà saisies : ni le barème ni la date ne peuvent changer ainsi.');
    }

    /**
     * @param  array<string, mixed>  $valides
     * @return array<string, mixed>
     */
    private function placerDansLeTemps(Examen $examen, Epreuve $epreuve, array $valides): array
    {
        if (isset($valides['heure_debut'])) {
            $valides['heure_debut'] .= ':00';
        }

        $sessionId = array_key_exists('session_examen_id', $valides) ? $valides['session_examen_id'] : $epreuve->session_examen_id;

        if ($sessionId !== null) {
            $session = $examen->sessions()->where('active', true)->find($sessionId) ?? $this->refuser('session_examen_id', 'Cette session n’est pas dans l’examen.');

            if (isset($valides['date']) && $valides['date'] !== $session->date->toDateString()) {
                $this->refuser('date', 'Une épreuve a la date de sa session.');
            }

            $valides['date'] = $session->date->toDateString();
        }

        $date = array_key_exists('date', $valides) ? $valides['date'] : $epreuve->date?->toDateString();

        if ($date === null) {
            return $examen->statut === StatutExamen::Ouvert || $epreuve->estRattrapage() ? $this->refuser('date', 'Indiquez la date de l’épreuve.') : $valides;
        }

        [$debut, $fin] = $epreuve->estRattrapage()
            ? [$epreuve->epreuveInitiale->date->toDateString(), $examen->anneeScolaire->date_fin->toDateString()]
            : [$examen->date_debut->toDateString(), $examen->date_fin->toDateString()];

        if (array_key_exists('date', $valides) && ($date < $debut || $date > $fin)) {
            $this->refuser('date', $epreuve->estRattrapage() ? 'Un rattrapage a lieu après l’épreuve initiale, dans l’année.' : 'Cette date sort de l’examen.');
        }

        return $valides;
    }
}
