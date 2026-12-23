<?php

namespace App\Support\Notes;

use App\Enums\StatutNote;
use App\Enums\StatutParticipation;
use App\Enums\TypeAnomalie;
use App\Models\AnomalieNote;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\ParticipationEpreuve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Anomalies et état des saisies, lus dans les données à chaque appel (F-NOT-003, F-NOT-006). */
final class ControleNotes
{
    /**
     * Anomalies d'une feuille. L'élève, la classe, la matière, l'examen et l'épreuve se lisent depuis `presence` et `feuille`.
     *
     * @return Collection<int, array{type: TypeAnomalie, feuille: EpreuveClasse, presence: ?ParticipationEpreuve, signalement: ?AnomalieNote}>
     */
    public static function anomalies(EpreuveClasse $feuille): Collection
    {
        $feuille->loadMissing(['epreuve', 'examen', 'classeAnnuelle', 'matiere']);
        $anomalies = collect();

        foreach (self::attendues($feuille->presences())->with(['note', 'participation.inscription.eleve'])->orderBy('id')->get() as $presence) {
            $valeur = $presence->note?->valeur;

            $type = match (true) {
                $presence->statut === null => TypeAnomalie::PresenceNonRelevee,
                ! $presence->statut->accepteUneNote() => $valeur === null ? null : TypeAnomalie::NoteSansPresence,
                $valeur === null => TypeAnomalie::NoteManquante,
                ValeurNote::sort($valeur, $feuille->epreuve) => TypeAnomalie::HorsBareme,
                default => null,
            };

            if ($type !== null) {
                $anomalies->push(['type' => $type, 'feuille' => $feuille, 'presence' => $presence, 'signalement' => null]);
            }
        }

        foreach ($feuille->anomaliesSignalees()->whereNull('traitee_le')->with('presence.participation.inscription.eleve')->orderBy('id')->get() as $signalement) {
            $anomalies->push(['type' => TypeAnomalie::Signalee, 'feuille' => $feuille, 'presence' => $signalement->presence, 'signalement' => $signalement]);
        }

        return $anomalies;
    }

    /**
     * Feuilles d'un examen que ce compte peut lire, avec `attendues` (élèves à noter ou à relever) et `renseignees` (SEC-003).
     *
     * @return Builder<EpreuveClasse>
     */
    public static function suivi(User $lecteur, Examen $examen): Builder
    {
        return Autorisation::limiter(self::feuilles($examen), $lecteur, 'notes.consulter')
            ->with(['epreuve', 'classeAnnuelle', 'matiere'])
            ->withCount([
                'presences as attendues' => fn (Builder $q) => self::attendues($q)
                    ->where(fn (Builder $s) => $s->whereNull('statut')->orWhere('statut', StatutNote::Present)),
                'presences as renseignees' => fn (Builder $q) => self::attendues($q)
                    ->where('statut', StatutNote::Present)->whereHas('note', fn (Builder $n) => $n->whereNotNull('valeur')),
            ]);
    }

    /**
     * Feuilles en service d'un examen, rattrapages compris.
     *
     * @return Builder<EpreuveClasse>
     */
    public static function feuilles(Examen $examen): Builder
    {
        return EpreuveClasse::query()->where(['examen_id' => $examen->id, 'active' => true])
            ->whereHas('epreuve', fn (Builder $q) => $q->where('active', true));
    }

    /** Lignes des élèves toujours concernés par l'examen. */
    public static function attendues(mixed $lignes): mixed
    {
        return $lignes->whereHas('participation', fn (Builder $q) => $q->where('statut', StatutParticipation::Active));
    }
}
