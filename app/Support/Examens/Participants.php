<?php

namespace App\Support\Examens;

use App\Enums\OrigineParticipation;
use App\Enums\StatutExamen;
use App\Enums\StatutInscription;
use App\Enums\StatutParticipation;
use App\Models\Epreuve;
use App\Models\EpreuveClasse;
use App\Models\Examen;
use App\Models\Inscription;
use App\Models\Participation;
use App\Models\ParticipationEpreuve;

/** Élèves concernés par un examen (F-EXA-004, RB-EXA-004). Appelé par les Actions, dans leur transaction. */
final class Participants
{
    /** Motif d'un retrait fait par le système, qui s'annule si l'inscription redevient valable. */
    public const RETRAIT = 'Inscription non valable dans une classe de l’examen';

    /**
     * Met la liste à jour avec les inscriptions validées. Les ajouts autorisés et les retraits décidés par une personne
     * sont gardés. Après l'ouverture, seules les classes tout juste ajoutées se complètent.
     *
     * @return array{ajoutes: int, retires: int}
     */
    public static function synchroniser(Examen $examen): array
    {
        $classes = $examen->classes()->where('active', true)->pluck('classe_annuelle_id');
        $ouvert = $examen->statut === StatutExamen::Ouvert;
        $bilan = ['ajoutes' => 0, 'retires' => 0];

        if (! $ouvert) {
            foreach ($examen->participations()->with('inscription')->get() as $participation) {
                $bilan['retires'] += self::rafraichir($participation, $classes->all());
            }
        }

        if ($ouvert) {
            // Classe retirée puis remise : ses élèves reviennent, s'ils y sont toujours.
            foreach ($examen->participations()->with('inscription')->where('motif', self::RETRAIT)->whereIn('classe_annuelle_id', $classes)->get() as $participation) {
                if ($participation->inscription->classe_annuelle_id === $participation->classe_annuelle_id) {
                    self::rafraichir($participation, $classes->all());
                }
            }
        }

        $aCompleter = $ouvert ? $classes->diff($examen->participations()->distinct()->pluck('classe_annuelle_id')) : $classes;

        $lignes = Inscription::query()
            ->where(['annee_scolaire_id' => $examen->annee_scolaire_id, 'statut' => StatutInscription::Validee])
            ->whereIn('classe_annuelle_id', $aCompleter)
            ->whereNotIn('id', $examen->participations()->select('inscription_id'))
            ->get(['id', 'classe_annuelle_id'])
            ->map(fn (Inscription $i): array => [
                'examen_id' => $examen->id,
                'inscription_id' => $i->id,
                'annee_scolaire_id' => $examen->annee_scolaire_id,
                'classe_annuelle_id' => $i->classe_annuelle_id,
                'origine' => OrigineParticipation::Automatique->value,
                'statut' => StatutParticipation::Active->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $lignes->chunk(200)->each(fn ($lot) => Participation::query()->insert($lot->values()->all()));

        return ['ajoutes' => $lignes->count()] + $bilan;
    }

    /** Une ligne de présence vide par participant et par épreuve de sa classe. Les rattrapages ont leurs propres élèves. */
    public static function preparerPresences(Examen $examen): void
    {
        $participants = $examen->participations()->where('statut', StatutParticipation::Active)->get()->groupBy('classe_annuelle_id');
        $epreuves = EpreuveClasse::query()->where(['examen_id' => $examen->id, 'active' => true])
            ->whereIn('epreuve_id', Epreuve::query()->where(['examen_id' => $examen->id, 'active' => true])->whereNull('epreuve_initiale_id')->select('id'))
            ->get();

        foreach ($epreuves as $epreuve) {
            $deja = $epreuve->presences()->pluck('participation_id')->flip();

            ($participants[$epreuve->classe_annuelle_id] ?? collect())
                ->reject(fn (Participation $p): bool => $deja->has($p->id))
                ->map(fn (Participation $p): array => [
                    'participation_id' => $p->id,
                    'epreuve_classe_id' => $epreuve->id,
                    'examen_id' => $examen->id,
                    'classe_annuelle_id' => $p->classe_annuelle_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
                ->chunk(200)->each(fn ($lot) => ParticipationEpreuve::query()->insert($lot->values()->all()));
        }
    }

    /** @param  list<int>  $classes */
    private static function rafraichir(Participation $participation, array $classes): int
    {
        $inscription = $participation->inscription;
        $classeValable = in_array($inscription->classe_annuelle_id, $classes, true);

        if ($participation->origine === OrigineParticipation::AjoutAutorise) {
            $valable = $classeValable && $inscription->statut !== StatutInscription::Annulee;
        } else {
            $valable = $classeValable && $inscription->statut === StatutInscription::Validee;
        }

        if (! $valable) {
            return $participation->statut === StatutParticipation::Active
                && $participation->update(['statut' => StatutParticipation::Retiree, 'motif' => self::RETRAIT]) ? 1 : 0;
        }

        // L'examen n'est pas ouvert : l'élève suit encore sa classe actuelle.
        $participation->classe_annuelle_id = $inscription->classe_annuelle_id;

        if ($participation->statut === StatutParticipation::Retiree && $participation->motif === self::RETRAIT) {
            $participation->fill(['statut' => StatutParticipation::Active, 'motif' => null]);
        }

        $participation->save();

        return 0;
    }
}
