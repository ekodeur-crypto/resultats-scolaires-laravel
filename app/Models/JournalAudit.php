<?php

namespace App\Models;

use App\Enums\ResultatOperation;
use App\Models\Concerns\LectureSeule;
use Database\Factories\JournalAuditFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Trace d'une opération sensible (RB-AUD-001, RB-AUD-002). Lecture seule. */
#[Fillable([
    'user_id',
    'date',
    'operation',
    'ressource',
    'ancienne_valeur',
    'nouvelle_valeur',
    'motif',
    'resultat',
])]
class JournalAudit extends Model
{
    /** @use HasFactory<JournalAuditFactory> */
    use HasFactory, LectureSeule;

    protected $table = 'journaux_audit';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'ancienne_valeur' => 'array',
            'nouvelle_valeur' => 'array',
            'resultat' => ResultatOperation::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
