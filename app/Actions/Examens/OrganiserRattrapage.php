<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ConstruitExamen;
use App\Enums\NatureEpreuve;
use App\Enums\StatutExamen;
use App\Enums\StatutParticipation;
use App\Models\Epreuve;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\Participation;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Organise un rattrapage pour certains élèves, dans tout type d’examen et jamais d’office. La première épreuve reste (F-EXA-005, RB-EXA-006). */
final class OrganiserRattrapage
{
    use ConstruitExamen;

    /** @param  array{participations: list<int>, date: string, heure_debut?: ?string, duree_minutes?: ?int, libelle?: string, nature?: string, consignes?: ?string, bareme_id?: int}  $donnees  sans barème : celui de l'épreuve initiale */
    public function executer(User $auteur, Epreuve $initiale, array $donnees): Epreuve
    {
        Autorisation::exiger($auteur, 'examens.creer_rattrapage', $initiale->examen);
        $initiale->refresh();

        $valides = Validator::make($donnees, [
            'participations' => ['required', 'list', 'min:1'],
            'participations.*' => ['integer', 'distinct'],
            'date' => ['required', 'date_format:Y-m-d'],
            'heure_debut' => ['nullable', 'date_format:H:i'],
            'duree_minutes' => ['nullable', 'integer', 'between:1,1440'],
            'libelle' => ['sometimes', 'required', 'string', 'max:120'],
            'nature' => ['sometimes', 'required', Rule::enum(NatureEpreuve::class)],
            'consignes' => ['nullable', 'string', 'max:2000'],
            'bareme_id' => ['sometimes', 'required', 'integer'],
        ])->validate();

        $eleves = Participation::query()->where('examen_id', $initiale->examen_id)->findMany($valides['participations']);
        $eleves->pluck('classe_annuelle_id')->unique()->each(fn (int $id) => $this->exigerClasse($auteur, 'examens.creer_rattrapage', $initiale->examen_id, $id));

        return $this->dansExamen($initiale->examen, function (Examen $examen) use ($auteur, $initiale, $valides, $eleves): Epreuve {
            $this->controler($examen, $initiale, $valides);

            if ($eleves->count() !== count($valides['participations']) || $eleves->contains(fn (Participation $p): bool => ! $this->peutRattraper($p, $initiale))) {
                $this->refuser('participations', 'Un rattrapage concerne des élèves dont la présence à l’épreuve est relevée et qui n’en ont pas déjà un en attente.');
            }

            $bareme = isset($valides['bareme_id'])
                ? $this->bareme((int) $valides['bareme_id'], $initiale->matiere_id, [])
                : $initiale->only(['bareme_id', 'note_minimale', 'note_maximale', 'pas']);
            $heure = blank($valides['heure_debut'] ?? null) ? null : "{$valides['heure_debut']}:00";
            unset($valides['participations'], $valides['bareme_id']);

            $rattrapage = new Epreuve(['examen_id' => $examen->id, 'matiere_id' => $initiale->matiere_id, 'epreuve_initiale_id' => $initiale->id, 'active' => true]);
            $this->enregistrer($auteur, $rattrapage, [
                'libelle' => mb_substr("Rattrapage : {$initiale->libelle}", 0, 120), ...$initiale->only(['nature', 'poids']), ...$valides, ...$bareme, 'heure_debut' => $heure,
            ], 'examens.creer_rattrapage');

            foreach ($eleves->groupBy('classe_annuelle_id') as $classeId => $groupe) {
                $classe = EpreuveClasse::query()->create([
                    'epreuve_id' => $rattrapage->id, 'examen_id' => $examen->id, 'classe_annuelle_id' => $classeId, 'matiere_id' => $initiale->matiere_id, 'active' => true,
                ]);
                $groupe->each(fn (Participation $p) => ParticipationEpreuve::query()->create([
                    'participation_id' => $p->id, 'epreuve_classe_id' => $classe->id, 'examen_id' => $examen->id, 'classe_annuelle_id' => $classeId,
                ]));
            }

            $this->tracer($auteur, $examen, 'examens.creer_rattrapage', $examen->statut, changements: ['epreuve' => $rattrapage->id, 'participations' => $eleves->modelKeys()]);

            return $rattrapage;
        });
    }

    /** @param  array<string, mixed>  $valides */
    private function controler(Examen $examen, Epreuve $initiale, array $valides): void
    {
        if ($examen->statut !== StatutExamen::Ouvert) {
            $this->refuser('examen', 'Un rattrapage s’organise quand l’examen est ouvert.');
        }

        if ($examen->regle_rattrapage === null) {
            $this->refuser('regle_rattrapage', 'Choisissez d’abord la note retenue après un rattrapage.');
        }

        if (! $initiale->active || $initiale->estRattrapage()) {
            $this->refuser('epreuve', 'Un rattrapage part de l’épreuve initiale.');
        }

        if ($valides['date'] < $initiale->date->toDateString() || $valides['date'] > $examen->anneeScolaire->date_fin->toDateString()) {
            $this->refuser('date', 'Un rattrapage a lieu après l’épreuve initiale, dans l’année.');
        }
    }

    private function peutRattraper(Participation $participation, Epreuve $initiale): bool
    {
        $lignes = fn (): Builder => ParticipationEpreuve::query()->where('participation_id', $participation->id);

        return $participation->statut === StatutParticipation::Active
            && $lignes()->whereNotNull('statut')->whereHas('epreuveClasse', fn (Builder $q) => $q->where(['epreuve_id' => $initiale->id, 'active' => true]))->exists()
            && ! $lignes()->whereNull('statut')->whereHas('epreuveClasse.epreuve', fn (Builder $q) => $q->where(['epreuve_initiale_id' => $initiale->id, 'active' => true]))->exists();
    }
}
