<?php

namespace App\Models;

use App\Enums\EtatSaisie;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\EpreuveClasseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/** Classe qui passe une épreuve : sa feuille de notes, avec son état (F-NOT-007). */
#[Fillable([
    'epreuve_id',
    'examen_id',
    'classe_annuelle_id',
    'matiere_id',
    'active',
    'statut_saisie',
])]
class EpreuveClasse extends Model
{
    /** @use HasFactory<EpreuveClasseFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'epreuves_classes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'statut_saisie' => EtatSaisie::class,
        ];
    }

    /** @return BelongsTo<Epreuve, $this> */
    public function epreuve(): BelongsTo
    {
        return $this->belongsTo(Epreuve::class);
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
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

    /** @return HasMany<ParticipationEpreuve, $this> */
    public function presences(): HasMany
    {
        return $this->hasMany(ParticipationEpreuve::class);
    }

    /** @return HasManyThrough<Note, ParticipationEpreuve, $this> */
    public function notes(): HasManyThrough
    {
        return $this->hasManyThrough(Note::class, ParticipationEpreuve::class);
    }

    /** @return HasMany<OperationNote, $this> */
    public function operations(): HasMany
    {
        return $this->hasMany(OperationNote::class);
    }

    /** @return HasMany<AnomalieNote, $this> */
    public function anomaliesSignalees(): HasMany
    {
        return $this->hasMany(AnomalieNote::class);
    }
}
