<?php

namespace App\Models;

use App\Enums\ActionHorsBareme;
use App\Enums\RegleStatut;
use App\Models\Concerns\FigeApresValidation;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ParametresNotationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Base commune et règles d'absence ou de dispense, versionnées (RB-NOT-006, RB-CFG-003). */
#[Fillable([
    'version',
    'base_commune',
    'regle_absence_justifiee',
    'regle_absence_injustifiee',
    'regle_dispense',
    'regle_non_evalue',
    'note_hors_bareme',
    'est_courante',
    'validee_le',
    'validee_par_id',
])]
class ParametresNotation extends Model
{
    /** @use HasFactory<ParametresNotationFactory> */
    use FigeApresValidation, HasFactory, NonSupprimable;

    protected $table = 'parametres_notation';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'base_commune' => 'decimal:2',
            'regle_absence_justifiee' => RegleStatut::class,
            'regle_absence_injustifiee' => RegleStatut::class,
            'regle_dispense' => RegleStatut::class,
            'regle_non_evalue' => RegleStatut::class,
            'note_hors_bareme' => ActionHorsBareme::class,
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
