<?php

namespace App\Models;

use App\Enums\StatutAnnee;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\AnneeScolaireFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Année scolaire : une seule est courante (F-ANN, RB-ANN-001, RB-ANN-002). */
#[Fillable([
    'intitule',
    'date_debut',
    'date_fin',
    'statut',
    'est_courante',
])]
class AnneeScolaire extends Model
{
    /** @use HasFactory<AnneeScolaireFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'annees_scolaires';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'statut' => StatutAnnee::class,
            'est_courante' => 'boolean',
        ];
    }

    /** @return HasMany<OperationAnnee, $this> */
    public function operations(): HasMany
    {
        return $this->hasMany(OperationAnnee::class);
    }

    /** @return HasMany<Periode, $this> */
    public function periodes(): HasMany
    {
        return $this->hasMany(Periode::class);
    }

    /** @return HasMany<ClasseAnnuelle, $this> */
    public function classesAnnuelles(): HasMany
    {
        return $this->hasMany(ClasseAnnuelle::class);
    }

    /** @return HasMany<MatiereEnseignee, $this> */
    public function matieresEnseignees(): HasMany
    {
        return $this->hasMany(MatiereEnseignee::class);
    }

    /** @return HasMany<Inscription, $this> */
    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    public static function courante(): ?self
    {
        return self::query()->where('est_courante', true)->first();
    }

    /** Année affichée dans la barre haute : la courante, sinon la plus récente encore ouverte. */
    public static function libelleAffiche(): string
    {
        $annee = self::courante() ?? self::query()
            ->where('statut', '!=', StatutAnnee::Cloturee)
            ->orderByDesc('date_debut')
            ->first();

        return $annee?->intitule ?? 'Aucune année';
    }
}
