<?php

namespace App\Models;

use App\Enums\EtatPublication;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\PublicationClasseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Publication pour une classe, avec la version exacte des résultats (F-PUB-005, F-PUB-007). */
#[Fillable([
    'publication_id',
    'classe_annuelle_id',
    'calcul_id',
    'classement_id',
    'groupe',
    'statut',
])]
class PublicationClasse extends Model
{
    /** @use HasFactory<PublicationClasseFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'publications_classes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'groupe' => 'boolean',
            'statut' => EtatPublication::class,
        ];
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function classeAnnuelle(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
    }

    /** @return BelongsTo<Calcul, $this> */
    public function calcul(): BelongsTo
    {
        return $this->belongsTo(Calcul::class);
    }

    /** @return BelongsTo<Classement, $this> */
    public function classement(): BelongsTo
    {
        return $this->belongsTo(Classement::class);
    }

    /** @return HasMany<ResultatPublie, $this> */
    public function resultats(): HasMany
    {
        return $this->hasMany(ResultatPublie::class);
    }

    /** @return HasMany<OperationPublication, $this> */
    public function operations(): HasMany
    {
        return $this->hasMany(OperationPublication::class);
    }
}
