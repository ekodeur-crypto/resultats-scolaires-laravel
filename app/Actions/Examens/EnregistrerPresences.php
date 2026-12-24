<?php

namespace App\Actions\Examens;

use App\Actions\Concerns\ModifieExamen;
use App\Enums\EtatSaisie;
use App\Enums\StatutExamen;
use App\Enums\StatutNote;
use App\Enums\StatutParticipation;
use App\Models\Epreuve;
use App\Models\Examen;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Relève présences, absences et dispenses d’une épreuve. Aucune valeur chiffrée n’en est déduite (F-EXA-007, RB-NOT-005, RB-NOT-006). */
final class EnregistrerPresences
{
    use ModifieExamen;

    /** @param  array<int, array{statut: string, justification?: ?string}>  $presences  par identifiant de participation ; les élèves absents de la liste ne changent pas */
    public function executer(User $auteur, Epreuve $epreuve, array $presences): void
    {
        $valides = Validator::make(['presences' => $presences], [
            'presences' => ['required', 'array'],
            'presences.*.statut' => ['required', Rule::enum(StatutNote::class)],
            'presences.*.justification' => ['nullable', 'string', 'max:1000', 'required_if:presences.*.statut,absence_justifiee'],
        ], ['presences.*.justification.required_if' => 'Indiquez la justification de l’absence.'])->validate()['presences'];

        $lignes = ParticipationEpreuve::query()->whereIn('participation_id', array_keys($valides))
            ->whereHas('epreuveClasse', fn (Builder $q) => $q->where(['epreuve_id' => $epreuve->id, 'active' => true]))
            ->whereHas('participation', fn (Builder $q) => $q->where('statut', StatutParticipation::Active));
        $permises = Autorisation::limiter(clone $lignes, User::query()->findOrFail($auteur->id), 'examens.enregistrer_absences')->count();

        if ($permises === 0 || $permises !== $lignes->count()) {
            throw new AuthorizationException('Vous n’avez pas ce droit sur tous ces élèves.');
        }

        $this->dansExamen($epreuve->examen, function (Examen $examen) use ($auteur, $epreuve, $lignes, $valides): void {
            if ($examen->statut !== StatutExamen::Ouvert) {
                $this->refuser('examen', 'Les présences se relèvent quand l’examen est ouvert.');
            }

            $actuelle = $epreuve->refresh();

            if (! $actuelle->active || $actuelle->date->isAfter(today())) {
                $this->refuser('epreuve', 'Cette épreuve n’a pas encore eu lieu.');
            }

            $lignes = $lignes->with(['epreuveClasse', 'note'])->lockForUpdate()->get();

            if ($lignes->count() !== count($valides)) {
                $this->refuser('presences', 'Un élève de la liste ne passe pas cette épreuve.');
            }

            foreach ($lignes as $ligne) {
                $saisie = $valides[$ligne->participation_id];

                if (in_array($ligne->epreuveClasse->statut_saisie, [EtatSaisie::Validee, EtatSaisie::Verrouillee], true)) {
                    $this->refuser('presences', 'La feuille de notes est déjà validée : renvoyez-la d’abord en saisie.');
                }

                // Une note ne s'efface jamais toute seule.
                if ($ligne->note?->valeur !== null && $saisie['statut'] !== StatutNote::Present->value) {
                    $this->refuser('presences', 'Un de ces élèves a déjà une note : effacez-la avant de le noter absent.');
                }

                if ($saisie['statut'] === StatutNote::RattrapagePrevu->value && $examen->regle_rattrapage === null) {
                    $this->refuser('presences', 'Cet examen ne prévoit pas de rattrapage.');
                }

                $this->enregistrer($auteur, $ligne, ['statut' => $saisie['statut'], 'justification' => $saisie['justification'] ?? null], 'examens.enregistrer_absences');
            }
        });
    }
}
