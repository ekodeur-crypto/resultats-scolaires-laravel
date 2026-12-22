<?php

namespace App\Models;

use App\Enums\NatureSerie;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\SerieFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Série ou filière. */
#[Fillable([
    'code',
    'libelle',
    'nature',
    'actif',
])]
class Serie extends Model
{
    /** @use HasFactory<SerieFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'series';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'nature' => NatureSerie::class,
            'actif' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Niveau, $this> */
    public function niveaux(): BelongsToMany
    {
        return $this->belongsToMany(Niveau::class, 'niveaux_series');
    }

    /** @return HasMany<Classe, $this> */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }
}
