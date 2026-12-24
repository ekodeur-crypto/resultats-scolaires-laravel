<?php

namespace App\Models;

use App\Enums\OrigineParticipation;
use App\Enums\StatutParticipation;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ParticipationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Élève concerné par un examen, dans sa classe du moment (F-EXA-004, RB-EXA-004). */
#[Fillable([
    'examen_id',
    'inscription_id',
    'annee_scolaire_id',
    'classe_annuelle_id',
    'origine',
    'statut',
    'motif',
])]
class Participation extends Model
{
    /** @use HasFactory<ParticipationFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'participations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'origine' => OrigineParticipation::class,
            'statut' => StatutParticipation::class,
        ];
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    /** @return BelongsTo<Inscription, $this> */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function classeAnnuelle(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
    }

    /** @return HasMany<ParticipationEpreuve, $this> */
    public function presences(): HasMany
    {
        return $this->hasMany(ParticipationEpreuve::class);
    }
}
