<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\AnomalieNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Anomalie signalée par une personne sur une feuille de notes, ou sur un élève de cette feuille (F-NOT-006, RB-NOT-009). */
#[Fillable([
    'epreuve_classe_id',
    'participation_epreuve_id',
    'description',
    'signalee_par_id',
    'traitee_le',
    'traitee_par_id',
    'reponse',
])]
class AnomalieNote extends Model
{
    /** @use HasFactory<AnomalieNoteFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'anomalies_notes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'traitee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<EpreuveClasse, $this> */
    public function epreuveClasse(): BelongsTo
    {
        return $this->belongsTo(EpreuveClasse::class);
    }

    /** @return BelongsTo<ParticipationEpreuve, $this> */
    public function presence(): BelongsTo
    {
        return $this->belongsTo(ParticipationEpreuve::class, 'participation_epreuve_id');
    }

    /** @return BelongsTo<User, $this> */
    public function signaleePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signalee_par_id');
    }

    /** @return BelongsTo<User, $this> */
    public function traiteePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traitee_par_id');
    }
}
