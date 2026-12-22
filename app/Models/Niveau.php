<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\NiveauFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Niveau scolaire permanent (6e, 5e…). */
#[Fillable([
    'cycle_id',
    'code',
    'libelle',
    'ordre',
    'actif',
])]
class Niveau extends Model
{
    /** @use HasFactory<NiveauFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'niveaux';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
            'actif' => 'boolean',
        ];
    }

    /** @return BelongsTo<Cycle, $this> */
    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    /** @return BelongsToMany<Serie, $this> */
    public function series(): BelongsToMany
    {
        return $this->belongsToMany(Serie::class, 'niveaux_series');
    }

    /** @return HasMany<Classe, $this> */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }

    /** Niveau actif qui suit dans l'ordre, ou null pour le dernier. */
    public function niveauSuivant(): ?self
    {
        return self::query()->where('actif', true)->where('ordre', '>', $this->ordre)->orderBy('ordre')->first();
    }
}
