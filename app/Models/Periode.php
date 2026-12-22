<?php

namespace App\Models;

use App\Enums\TypePeriode;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\PeriodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Trimestre (ou semestre) d'une année scolaire (MCD H6). */
#[Fillable([
    'annee_scolaire_id',
    'type',
    'numero',
    'libelle',
    'date_debut',
    'date_fin',
])]
class Periode extends Model
{
    /** @use HasFactory<PeriodeFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'periodes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TypePeriode::class,
            'numero' => 'integer',
            'date_debut' => 'date',
            'date_fin' => 'date',
        ];
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }
}
