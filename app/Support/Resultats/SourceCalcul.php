<?php

namespace App\Support\Resultats;

use App\Enums\PorteeCalcul;
use App\Enums\StatutCalcul;
use App\Enums\StatutExamen;
use App\Models\AnneeScolaire;
use App\Models\Calcul;
use App\Models\ClasseAnnuelle;
use App\Models\Examen;
use App\Models\Periode;
use Illuminate\Database\Eloquent\Builder;

/** Ce que l'on calcule : un examen, une période ou une année (F-CAL-008). */
final readonly class SourceCalcul
{
    private function __construct(
        public PorteeCalcul $portee,
        public int $anneeId,
        public ?int $examenId = null,
        public ?int $periodeId = null,
    ) {}

    public static function de(Examen|Periode|AnneeScolaire $source): self
    {
        return match (true) {
            $source instanceof Examen => new self(PorteeCalcul::Examen, $source->annee_scolaire_id, examenId: $source->id),
            $source instanceof Periode => new self(PorteeCalcul::Periode, $source->annee_scolaire_id, periodeId: $source->id),
            default => new self(PorteeCalcul::Annee, $source->id),
        };
    }

    public static function duCalcul(Calcul $calcul): self
    {
        return new self($calcul->portee, $calcul->annee_scolaire_id, $calcul->examen_id, $calcul->periode_id);
    }

    /** @return array<string, mixed> colonnes communes aux calculs et aux classements */
    public function cle(): array
    {
        return ['portee' => $this->portee, 'annee_scolaire_id' => $this->anneeId, 'examen_id' => $this->examenId, 'periode_id' => $this->periodeId];
    }

    /** @return Builder<Calcul> toutes les versions, pour cette classe */
    public function calculs(ClasseAnnuelle $classe): Builder
    {
        return Calcul::query()->where([...$this->cle(), 'classe_annuelle_id' => $classe->id]);
    }

    public function officiel(ClasseAnnuelle $classe): ?Calcul
    {
        return $this->calculs($classe)->where('statut', StatutCalcul::Valide)->first();
    }

    /** @return Builder<Examen> examens concernés, sauf ceux annulés */
    public function examens(): Builder
    {
        return Examen::query()->where('annee_scolaire_id', $this->anneeId)->where('statut', '!=', StatutExamen::Annule)
            ->when($this->examenId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->when($this->periodeId, fn (Builder $q, int $id) => $q->where('periode_id', $id));
    }

    public function donnees(ClasseAnnuelle $classe): DonneesCalcul
    {
        return $this->portee === PorteeCalcul::Annee ? DonneesAnnuelles::lire($this, $classe) : DonneesExamens::lire($this, $classe);
    }
}
