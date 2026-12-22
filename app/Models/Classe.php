<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\ClasseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Classe permanente (6e A), ouverte chaque année par une ClasseAnnuelle (MCD H4). */
#[Fillable([
    'niveau_id',
    'serie_id',
    'code',
    'nom',
    'actif',
])]
class Classe extends Model
{
    /** @use HasFactory<ClasseFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'classes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    /** @return BelongsTo<Niveau, $this> */
    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class);
    }

    /** @return BelongsTo<Serie, $this> */
    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    /** @return HasMany<ClasseAnnuelle, $this> */
    public function classesAnnuelles(): HasMany
    {
        return $this->hasMany(ClasseAnnuelle::class);
    }
}
