<?php

namespace App\Models;

use App\Enums\Sens;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\CritereDepartageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Critère qui départage des élèves à égalité (RB-CAL-014). */
#[Fillable([
    'parametres_calcul_id',
    'ordre',
    'critere',
    'sens',
])]
class CritereDepartage extends Model
{
    /** @use HasFactory<CritereDepartageFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'criteres_departage';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
            'sens' => Sens::class,
        ];
    }

    /** @return BelongsTo<ParametresCalcul, $this> */
    public function parametresCalcul(): BelongsTo
    {
        return $this->belongsTo(ParametresCalcul::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $critere): void {
            if ($critere->parametresCalcul?->validee_le !== null) {
                throw new LogicException('Ces paramètres sont validés : créez une nouvelle version.');
            }
        });
    }
}
