<?php

namespace App\Support\Deliberations;

use App\Enums\StatutCalcul;
use App\Models\Decision;
use App\Models\Deliberation;
use App\Models\SourceResultat;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Collection;

/** Vue d'ensemble d'une délibération : résultats, propositions et décisions de chaque élève (F-DEL-001). */
final class DossierDeliberation
{
    /** @return Collection<int, array<string, mixed>> dans l'ordre alphabétique */
    public static function lire(User $lecteur, Deliberation $deliberation): Collection
    {
        return Autorisation::limiter($deliberation->decisions()->getQuery(), $lecteur, 'deliberations.consulter')
            ->with(['inscription.eleve', 'resultat.calcul', 'resultat.matieres.matiere', 'resultat.sources.source.calcul.periode', 'proposition', 'choix', 'niveauVise', 'serieVisee'])->get()
            ->map(fn (Decision $d): array => [
                'decision' => $d,
                'eleve' => $d->inscription->eleve,
                'moyenne' => $d->resultat->moyenne_officielle,
                'annee_incomplete' => $d->resultat->partiel,
                'periodes' => $d->resultat->sources->mapWithKeys(fn (SourceResultat $s): array => [$s->source->calcul->periode->libelle => $s->source->moyenne_officielle])->all(),
                'matieres' => $d->resultat->matieres->pluck('moyenne_officielle', 'matiere.libelle')->all(),
                'rang' => Mesures::rang($d->resultat),
                'absences_injustifiees' => Mesures::absences($d->inscription),
                // Une décision validée reste, mais on signale que ses résultats ont été refaits depuis.
                'resultats_refaits' => $d->resultat->calcul->statut !== StatutCalcul::Valide,
            ])
            ->sortBy(fn (array $l): string => "{$l['eleve']->nom} {$l['eleve']->prenoms}")->values();
    }
}
