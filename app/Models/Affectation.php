<?php

namespace App\Models;

use App\Enums\StatutAffectation;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\AffectationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** Enseignant, classe, matière et année : définit ce qu'il peut voir et saisir (RB-ENS-001 à 006). */
#[Fillable([
    'enseignant_id',
    'annee_scolaire_id',
    'classe_annuelle_id',
    'matiere_id',
    'debut',
    'fin',
    'statut',
])]
class Affectation extends Model
{
    /** @use HasFactory<AffectationFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'affectations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'debut' => 'date',
            'fin' => 'date',
            'statut' => StatutAffectation::class,
        ];
    }

    /** @return BelongsTo<Enseignant, $this> */
    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function classeAnnuelle(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
    }

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    /** @return HasMany<Remplacement, $this> */
    public function remplacements(): HasMany
    {
        return $this->hasMany(Remplacement::class, 'remplacee_id');
    }

    /** Affectations qui donnent ou donneront un accès : pas encore terminées. */
    #[Scope]
    protected function enCoursOuAVenir(Builder $query): void
    {
        $query->where('statut', StatutAffectation::Active)
            ->where(fn (Builder $q) => $q->whereNull('fin')->orWhereDate('fin', '>=', now()->toDateString()));
    }

    /** Affectations qui donnent un accès à cette date (RB-ENS-006). La date de fin est incluse. */
    #[Scope]
    protected function actives(Builder $query, ?Carbon $date = null): void
    {
        $jour = ($date ?? now())->toDateString();

        $query->where('statut', StatutAffectation::Active)
            ->whereDate('debut', '<=', $jour)
            ->where(fn (Builder $q) => $q->whereNull('fin')->orWhereDate('fin', '>=', $jour));
    }
}
