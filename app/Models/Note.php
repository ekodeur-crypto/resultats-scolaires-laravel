<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Note d’un élève à une épreuve, dans le barème de l’épreuve (F-NOT-001, RB-NOT-002). Sans valeur : note manquante, jamais zéro (RB-NOT-004). */
#[Fillable([
    'participation_epreuve_id',
    'valeur',
    'hors_bareme',
    'auteur_id',
    'saisie_le',
])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'notes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'valeur' => 'decimal:2',
            'hors_bareme' => 'boolean',
            'saisie_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<ParticipationEpreuve, $this> */
    public function presence(): BelongsTo
    {
        return $this->belongsTo(ParticipationEpreuve::class, 'participation_epreuve_id');
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    /** @return HasMany<CorrectionNote, $this> */
    public function corrections(): HasMany
    {
        return $this->hasMany(CorrectionNote::class);
    }
}
