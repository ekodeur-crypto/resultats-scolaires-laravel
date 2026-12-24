<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\RangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rang d’un élève dans un classement ; vide s’il n’est pas classé (F-CAL-007, RB-CAL-015). */
#[Fillable([
    'classement_id',
    'resultat_id',
    'valeur',
    'rang',
])]
class Rang extends Model
{
    /** @use HasFactory<RangFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'rangs';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'valeur' => 'decimal:4',
            'rang' => 'integer',
        ];
    }

    /** @return BelongsTo<Classement, $this> */
    public function classement(): BelongsTo
    {
        return $this->belongsTo(Classement::class);
    }

    /** @return BelongsTo<Resultat, $this> */
    public function resultat(): BelongsTo
    {
        return $this->belongsTo(Resultat::class);
    }
}
