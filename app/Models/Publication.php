<?php

namespace App\Models;

use App\Enums\PorteeCalcul;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\PublicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Acte de publication : un examen, un trimestre ou une année (F-PUB-003, RB-PUB-002, RB-PUB-004). */
#[Fillable([
    'annee_scolaire_id',
    'portee',
    'examen_id',
    'periode_id',
    'avec_rang',
    'avec_decision',
    'publiee_par_id',
    'publiee_le',
])]
class Publication extends Model
{
    /** @use HasFactory<PublicationFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'publications';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'portee' => PorteeCalcul::class,
            'avec_rang' => 'boolean',
            'avec_decision' => 'boolean',
            'publiee_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<AnneeScolaire, $this> */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    /** @return BelongsTo<Periode, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /** @return BelongsTo<User, $this> */
    public function publieePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publiee_par_id');
    }

    /** @return HasMany<PublicationClasse, $this> */
    public function classes(): HasMany
    {
        return $this->hasMany(PublicationClasse::class);
    }

    /** Nom de ce qui est publié, pour les listes et les messages. */
    public function intitule(): string
    {
        return $this->examen?->intitule ?? $this->periode?->libelle ?? "Année {$this->anneeScolaire->intitule}";
    }
}
