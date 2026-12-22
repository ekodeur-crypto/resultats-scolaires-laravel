<?php

namespace App\Models;

use App\Enums\StatutAnnee;
use App\Enums\TypeOperationAnnee;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\OperationAnneeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Activation, clôture ou réouverture d'une année, avec son auteur (RB-ANN-005, RB-ANN-006). */
#[Fillable([
    'annee_scolaire_id',
    'user_id',
    'operation',
    'statut_avant',
    'statut_apres',
    'motif',
    'anomalies',
    'effectuee_le',
])]
class OperationAnnee extends Model
{
    /** @use HasFactory<OperationAnneeFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'operations_annees';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operation' => TypeOperationAnnee::class,
            'statut_avant' => StatutAnnee::class,
            'statut_apres' => StatutAnnee::class,
            'anomalies' => 'array',
            'effectuee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $operation): void {
            if ($operation->operation !== TypeOperationAnnee::Activation && blank($operation->motif)) {
                throw new LogicException('Un motif est obligatoire pour clôturer ou rouvrir une année.');
            }
        });
    }
}
