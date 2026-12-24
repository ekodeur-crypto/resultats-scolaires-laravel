<?php

namespace App\Models;

use App\Enums\NatureEpreuve;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\EpreuveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Épreuve d’un examen, avec ses propres date, barème et poids (F-EXA-003, RB-EXA-005). Un rattrapage est relié à l’épreuve initiale (RB-EXA-006). */
#[Fillable([
    'examen_id',
    'session_examen_id',
    'matiere_id',
    'epreuve_initiale_id',
    'libelle',
    'nature',
    'date',
    'heure_debut',
    'duree_minutes',
    'consignes',
    'bareme_id',
    'note_minimale',
    'note_maximale',
    'pas',
    'poids',
    'active',
])]
class Epreuve extends Model
{
    /** @use HasFactory<EpreuveFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'epreuves';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'nature' => NatureEpreuve::class,
            'date' => 'date',
            'duree_minutes' => 'integer',
            'note_minimale' => 'decimal:2',
            'note_maximale' => 'decimal:2',
            'pas' => 'decimal:2',
            'poids' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    /** @return BelongsTo<SessionExamen, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(SessionExamen::class, 'session_examen_id');
    }

    /** @return BelongsTo<Matiere, $this> */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    /** @return BelongsTo<Bareme, $this> */
    public function bareme(): BelongsTo
    {
        return $this->belongsTo(Bareme::class);
    }

    /** @return BelongsTo<Epreuve, $this> */
    public function epreuveInitiale(): BelongsTo
    {
        return $this->belongsTo(Epreuve::class);
    }

    /** @return HasMany<Epreuve, $this> */
    public function rattrapages(): HasMany
    {
        return $this->hasMany(Epreuve::class, 'epreuve_initiale_id');
    }

    /** @return HasMany<EpreuveClasse, $this> */
    public function classes(): HasMany
    {
        return $this->hasMany(EpreuveClasse::class);
    }

    public function estRattrapage(): bool
    {
        return $this->epreuve_initiale_id !== null;
    }
}
