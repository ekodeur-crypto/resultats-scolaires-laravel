<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\CorrectionNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Correction d’une note verrouillée : l’ancienne valeur et son auteur restent (F-NOT-008, RB-NOT-011). */
#[Fillable([
    'note_id',
    'ancienne_valeur',
    'nouvelle_valeur',
    'ancien_auteur_id',
    'motif',
    'auteur_id',
    'effectuee_le',
])]
class CorrectionNote extends Model
{
    /** @use HasFactory<CorrectionNoteFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'corrections_notes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ancienne_valeur' => 'decimal:2',
            'nouvelle_valeur' => 'decimal:2',
            'effectuee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<Note, $this> */
    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }

    /** @return BelongsTo<User, $this> */
    public function ancienAuteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ancien_auteur_id');
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }
}
