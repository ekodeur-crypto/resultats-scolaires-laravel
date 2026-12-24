<?php

namespace App\Models;

use App\Enums\EtatSauvegarde;
use App\Enums\OperationCritique;
use App\Enums\OrigineSauvegarde;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\SauvegardeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Registre des sauvegardes : la ligne reste quand le fichier est retiré (F-SAU-003, F-SAU-004). */
#[Fillable([
    'date',
    'origine',
    'operation',
    'auteur_id',
    'fichier',
    'taille',
    'empreinte',
    'etat',
    'controlee_le',
    'erreur',
    'retiree_le',
])]
class Sauvegarde extends Model
{
    /** @use HasFactory<SauvegardeFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'sauvegardes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'origine' => OrigineSauvegarde::class,
            'operation' => OperationCritique::class,
            'taille' => 'integer',
            'etat' => EtatSauvegarde::class,
            'controlee_le' => 'datetime',
            'retiree_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    /** @return HasMany<Restauration, $this> */
    public function restaurations(): HasMany
    {
        return $this->hasMany(Restauration::class);
    }

    /** Fichier présent et relu avec succès : on peut le restaurer (RB-SAU-004). */
    public function utilisable(): bool
    {
        return $this->etat === EtatSauvegarde::Reussie && $this->retiree_le === null;
    }
}
