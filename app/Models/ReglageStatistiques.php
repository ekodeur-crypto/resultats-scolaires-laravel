<?php

namespace App\Models;

use App\Models\Concerns\FigeApresValidation;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ReglageStatistiquesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Seuil de réussite et tranches de moyennes, choisis par l'école et versionnés (décision 0016, V6). */
#[Fillable([
    'version',
    'base',
    'seuil_reussite',
    'tranches',
    'est_courante',
    'validee_le',
    'validee_par_id',
])]
class ReglageStatistiques extends Model
{
    /** @use HasFactory<ReglageStatistiquesFactory> */
    use FigeApresValidation, HasFactory, NonSupprimable;

    protected $table = 'reglages_statistiques';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'base' => 'decimal:2',
            'seuil_reussite' => 'decimal:2',
            'tranches' => 'array',
            'est_courante' => 'boolean',
            'validee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function valideePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validee_par_id');
    }
}
