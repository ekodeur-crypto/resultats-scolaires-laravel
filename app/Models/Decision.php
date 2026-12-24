<?php

namespace App\Models;

use App\Enums\StatutDecision;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\DecisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Décision d’un élève : proposition automatique, choix retenu, auteur, date et motif (F-DEL-005, RB-DEL-002 à 007). */
#[Fillable([
    'deliberation_id',
    'inscription_id',
    'resultat_id',
    'proposition_id',
    'regle_progression_id',
    'explication',
    'choix_id',
    'niveau_vise_id',
    'serie_visee_id',
    'motif',
    'statut',
    'validee_par_id',
    'validee_le',
])]
class Decision extends Model
{
    /** @use HasFactory<DecisionFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'decisions';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'explication' => 'array',
            'statut' => StatutDecision::class,
            'validee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<Deliberation, $this> */
    public function deliberation(): BelongsTo
    {
        return $this->belongsTo(Deliberation::class);
    }

    /** @return BelongsTo<Inscription, $this> */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /** @return BelongsTo<Resultat, $this> */
    public function resultat(): BelongsTo
    {
        return $this->belongsTo(Resultat::class);
    }

    /** @return BelongsTo<TypeDecision, $this> */
    public function proposition(): BelongsTo
    {
        return $this->belongsTo(TypeDecision::class, 'proposition_id');
    }

    /** @return BelongsTo<RegleProgression, $this> */
    public function regleProgression(): BelongsTo
    {
        return $this->belongsTo(RegleProgression::class);
    }

    /** @return BelongsTo<TypeDecision, $this> */
    public function choix(): BelongsTo
    {
        return $this->belongsTo(TypeDecision::class, 'choix_id');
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
    public function valideePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validee_par_id');
    }

    /** @return HasMany<OperationDecision, $this> */
    public function operations(): HasMany
    {
        return $this->hasMany(OperationDecision::class);
    }

    /** @return HasMany<Inscription, $this> */
    public function inscriptionsPreparees(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }
}
