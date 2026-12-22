<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\CoefficientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/** Coefficient daté : un changement ferme l'ancienne ligne (RB-PED-003, RB-PED-004). */
#[Fillable([
    'matiere_enseignee_id',
    'valeur',
    'applicable_du',
    'applicable_au',
    'motif',
])]
class Coefficient extends Model
{
    /** @use HasFactory<CoefficientFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'coefficients';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'valeur' => 'decimal:2',
            'applicable_du' => 'date',
            'applicable_au' => 'date',
        ];
    }

    /** @return BelongsTo<MatiereEnseignee, $this> */
    public function matiereEnseignee(): BelongsTo
    {
        return $this->belongsTo(MatiereEnseignee::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $coefficient): void {
            // Comparé après arrondi à deux décimales, comme en base : 0,001 est refusé aussi.
            if ((float) $coefficient->valeur <= 0) {
                throw new LogicException('Un coefficient est strictement positif (RB-PED-003).');
            }
        });
    }

    #[Scope]
    protected function enVigueur(Builder $query, ?Carbon $date = null): void
    {
        $jour = ($date ?? now())->toDateString();

        $query->whereDate('applicable_du', '<=', $jour)
            ->where(fn (Builder $q) => $q->whereNull('applicable_au')->orWhereDate('applicable_au', '>=', $jour));
    }
}
