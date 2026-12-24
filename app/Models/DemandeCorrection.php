<?php

namespace App\Models;

use App\Enums\StatutDemandeCorrection;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\DemandeCorrectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Demande de correction d’une note déjà publiée (RB-PUB-007, CF-001 § 4.4). */
#[Fillable([
    'participation_epreuve_id',
    'ancienne_valeur',
    'valeur_proposee',
    'motif',
    'statut',
    'demandeur_id',
    'demandee_le',
    'traitee_par_id',
    'traitee_le',
    'motif_refus',
    'correction_note_id',
])]
class DemandeCorrection extends Model
{
    /** @use HasFactory<DemandeCorrectionFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'demandes_corrections';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ancienne_valeur' => 'decimal:2',
            'valeur_proposee' => 'decimal:2',
            'statut' => StatutDemandeCorrection::class,
            'demandee_le' => 'datetime',
            'traitee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<ParticipationEpreuve, $this> */
    public function presence(): BelongsTo
    {
        return $this->belongsTo(ParticipationEpreuve::class, 'participation_epreuve_id');
    }

    /** @return BelongsTo<User, $this> */
    public function demandeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'demandeur_id');
    }

    /** @return BelongsTo<User, $this> */
    public function traiteePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traitee_par_id');
    }

    /** @return BelongsTo<CorrectionNote, $this> */
    public function correctionNote(): BelongsTo
    {
        return $this->belongsTo(CorrectionNote::class);
    }
}
