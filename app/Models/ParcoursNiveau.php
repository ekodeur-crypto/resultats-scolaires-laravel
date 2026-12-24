<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use App\Models\Concerns\SuitVersionProgression;
use Database\Factories\ParcoursNiveauFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Niveau et série possibles après un niveau ; sans suite, la scolarité se termine (F-DEL-006). */
#[Fillable([
    'version_progression_id',
    'niveau_id',
    'serie_id',
    'niveau_suivant_id',
    'serie_suivante_id',
])]
class ParcoursNiveau extends Model
{
    /** @use HasFactory<ParcoursNiveauFactory> */
    use HasFactory, NonSupprimable, SuitVersionProgression;

    protected $table = 'parcours_niveaux';

    /** @return BelongsTo<VersionProgression, $this> */
    public function versionProgression(): BelongsTo
    {
        return $this->belongsTo(VersionProgression::class);
    }

    /** @return BelongsTo<Niveau, $this> */
    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class);
    }

    /** @return BelongsTo<Serie, $this> */
    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    /** @return BelongsTo<Niveau, $this> */
    public function niveauSuivant(): BelongsTo
    {
        return $this->belongsTo(Niveau::class, 'niveau_suivant_id');
    }

    /** @return BelongsTo<Serie, $this> */
    public function serieSuivante(): BelongsTo
    {
        return $this->belongsTo(Serie::class, 'serie_suivante_id');
    }

    protected function versionConcernee(): ?VersionProgression
    {
        return $this->versionProgression;
    }
}
