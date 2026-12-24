<?php

namespace App\Models;

use App\Enums\StatutExamen;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\OperationExamenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Historique d’un examen : états et modifications de sa configuration (RB-EXA-008). */
#[Fillable([
    'examen_id',
    'user_id',
    'operation',
    'statut_avant',
    'statut_apres',
    'motif',
    'changements',
    'effectuee_le',
])]
class OperationExamen extends Model
{
    /** @use HasFactory<OperationExamenFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'operations_examens';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'statut_avant' => StatutExamen::class,
            'statut_apres' => StatutExamen::class,
            'changements' => 'array',
            'effectuee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
