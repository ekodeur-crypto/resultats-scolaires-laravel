<?php

namespace App\Models;

use App\Enums\EtapeDecision;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\OperationDecisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Étape d’une décision, jamais réécrite (RB-DEL-004, RB-DEL-005, REC-018). */
#[Fillable([
    'decision_id',
    'type',
    'type_decision_id',
    'niveau_vise_id',
    'serie_visee_id',
    'motif',
    'auteur_id',
    'date',
])]
class OperationDecision extends Model
{
    /** @use HasFactory<OperationDecisionFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'operations_decisions';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => EtapeDecision::class,
            'date' => 'datetime',
        ];
    }

    /** @return BelongsTo<Decision, $this> */
    public function decision(): BelongsTo
    {
        return $this->belongsTo(Decision::class);
    }

    /** @return BelongsTo<TypeDecision, $this> */
    public function typeDecision(): BelongsTo
    {
        return $this->belongsTo(TypeDecision::class);
    }

    /** @return BelongsTo<Niveau, $this> */
    public function niveauVise(): BelongsTo
    {
        return $this->belongsTo(Niveau::class, 'niveau_vise_id');
    }

    /** @return BelongsTo<Serie, $this> */
    public function serieVisee(): BelongsTo
    {
        return $this->belongsTo(Serie::class, 'serie_visee_id');
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }
}
