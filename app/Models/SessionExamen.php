<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\SessionExamenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Demi-journée ou journée d’un examen (F-EXA-003). Facultative : un devoir n’en a pas besoin. */
#[Fillable([
    'examen_id',
    'libelle',
    'date',
    'heure_debut',
    'heure_fin',
    'active',
])]
class SessionExamen extends Model
{
    /** @use HasFactory<SessionExamenFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'sessions_examens';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    /** @return HasMany<Epreuve, $this> */
    public function epreuves(): HasMany
    {
        return $this->hasMany(Epreuve::class);
    }
}
