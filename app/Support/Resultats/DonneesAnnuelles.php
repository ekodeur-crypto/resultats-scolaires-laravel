<?php

namespace App\Support\Resultats;

use App\Enums\PorteeCalcul;
use App\Enums\StatutCalcul;
use App\Enums\StatutExamen;
use App\Enums\StatutInscription;
use App\Enums\StatutParticipation;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Inscription;
use App\Models\Participation;
use App\Models\Periode;
use App\Models\Resultat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Résultats validés de chaque période, pour les élèves inscrits dans la classe (F-CAL-008). */
final readonly class DonneesAnnuelles implements DonneesCalcul
{
    /**
     * @param  Collection<int, Periode>  $periodes  par identifiant, dans l'ordre
     * @param  array<int, array<int, Resultat>>  $dossiers  par inscription puis par période
     * @param  list<string>  $manques
     */
    private function __construct(public Collection $periodes, public array $dossiers, private array $manques) {}

    public static function lire(SourceCalcul $source, ClasseAnnuelle $classe): self
    {
        $periodes = Periode::query()->where('annee_scolaire_id', $source->anneeId)->orderBy('numero')->get()->keyBy('id');
        $inscriptions = Inscription::query()->where(['classe_annuelle_id' => $classe->id, 'statut' => StatutInscription::Validee])->orderBy('id')->pluck('id');
        $dossiers = $inscriptions->mapWithKeys(fn (int $id): array => [$id => []])->all();

        // Un élève venu d'une autre classe garde ses résultats de là-bas.
        $resultats = Resultat::query()->whereIn('inscription_id', $inscriptions)
            ->whereHas('calcul', fn (Builder $q) => $q->where(['portee' => PorteeCalcul::Periode, 'statut' => StatutCalcul::Valide, 'annee_scolaire_id' => $source->anneeId]))
            ->with(['calcul', 'matieres'])->orderBy('id')->get();

        foreach ($resultats as $resultat) {
            $dossiers[$resultat->inscription_id][$resultat->calcul->periode_id] = $resultat;
        }

        $participations = Participation::query()->whereIn('inscription_id', $inscriptions)->where('statut', StatutParticipation::Active)
            ->whereHas('examen', fn (Builder $q) => $q->whereIn('statut', [StatutExamen::Ouvert, StatutExamen::Clos]))
            ->with('examen')->get()->groupBy('examen.periode_id');
        $manques = [];

        foreach ($periodes as $id => $periode) {
            $sans = ($participations[$id] ?? collect())->pluck('inscription_id')->unique()->filter(fn (int $i): bool => ! isset($dossiers[$i][$id]))->count();
            $valide = Calcul::query()->where(['classe_annuelle_id' => $classe->id, 'portee' => PorteeCalcul::Periode, 'periode_id' => $id, 'statut' => StatutCalcul::Valide])->exists();

            if (! $valide || $sans > 0) {
                $manques[] = "{$periode->libelle} : résultats à valider".($valide ? " pour {$sans} élève(s)." : '.');
            }
        }

        return new self($periodes, $dossiers, $manques);
    }

    public function blocages(): array
    {
        return [
            ...($this->dossiers === [] ? ['Aucun élève n’est inscrit dans cette classe.'] : []),
            ...($this->periodes->isEmpty() ? ['Cette année n’a aucune période.'] : []),
            ...$this->manques,
            ...$this->depassees(),
            ...($this->bases()->count() > 1 ? ['Les périodes n’ont pas la même base de notation.'] : []),
        ];
    }

    public function baseCommune(): string
    {
        return $this->bases()->first();
    }

    public function empreinte(): string
    {
        return hash('sha256', json_encode(array_map(fn (array $siens): array => array_map(fn (Resultat $r): int => $r->id, $siens), $this->dossiers), JSON_THROW_ON_ERROR));
    }

    /** @return list<string> périodes dont une note ou une règle a changé depuis la validation (RB-CAL-012) */
    private function depassees(): array
    {
        return collect($this->dossiers)->flatten()->map(fn (Resultat $r): Calcul => $r->calcul)->unique('id')
            ->filter(ControleCalcul::perime(...))->map(fn (Calcul $c): string => $this->periodes[$c->periode_id]->libelle)
            ->unique()->map(fn (string $periode): string => "{$periode} : résultats à refaire.")->values()->all();
    }

    /** @return Collection<int, string> */
    private function bases(): Collection
    {
        return collect($this->dossiers)->flatten()->map(fn (Resultat $r): string => $r->calcul->base_commune)->unique()->values();
    }
}
