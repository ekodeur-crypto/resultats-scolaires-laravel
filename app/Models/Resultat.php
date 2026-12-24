<?php

namespace App\Models;

use App\Enums\EtatResultat;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ResultatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Moyenne générale d’un élève dans un calcul : valeur exacte et valeur officielle (F-CAL-003, RB-CAL-011). */
#[Fillable([
    'calcul_id',
    'inscription_id',
    'etat',
    'moyenne_exacte',
    'moyenne_officielle',
    'partiel',
])]
class Resultat extends Model
{
    /** @use HasFactory<ResultatFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'resultats';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'etat' => EtatResultat::class,
            'moyenne_officielle' => 'decimal:4',
            'partiel' => 'boolean',
        ];
    }

    /** @return BelongsTo<Calcul, $this> */
    public function calcul(): BelongsTo
    {
        return $this->belongsTo(Calcul::class);
    }

    /** @return BelongsTo<Inscription, $this> */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /** @return HasMany<ResultatMatiere, $this> */
    public function matieres(): HasMany
    {
        return $this->hasMany(ResultatMatiere::class);
    }

    /** @return HasMany<SourceResultat, $this> */
    public function sources(): HasMany
    {
        return $this->hasMany(SourceResultat::class);
    }

    /** @return HasMany<Rang, $this> */
    public function rangs(): HasMany
    {
        return $this->hasMany(Rang::class);
    }
}
