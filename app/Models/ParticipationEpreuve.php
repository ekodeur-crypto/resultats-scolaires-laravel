<?php

namespace App\Models;

use App\Enums\StatutNote;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ParticipationEpreuveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Présence d’un élève à une épreuve (F-EXA-007). Sans statut : pas encore relevée. La note s’y rattache. */
#[Fillable([
    'participation_id',
    'epreuve_classe_id',
    'examen_id',
    'classe_annuelle_id',
    'statut',
    'justification',
])]
class ParticipationEpreuve extends Model
{
    /** @use HasFactory<ParticipationEpreuveFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'participations_epreuves';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'statut' => StatutNote::class,
        ];
    }

    /** @return BelongsTo<Participation, $this> */
    public function participation(): BelongsTo
    {
        return $this->belongsTo(Participation::class);
    }

    /** @return BelongsTo<EpreuveClasse, $this> */
    public function epreuveClasse(): BelongsTo
    {
        return $this->belongsTo(EpreuveClasse::class);
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    /** @return HasOne<Note, $this> */
    public function note(): HasOne
    {
        return $this->hasOne(Note::class);
    }
}
