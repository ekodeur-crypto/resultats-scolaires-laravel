<?php

namespace App\Models;

use App\Enums\EtatPublication;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ResultatPublieFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Ce qu’un élève et ses parents peuvent lire, figé au moment de publier (RB-PUB-001, RB-PUB-006, RB-ADM-006). */
#[Fillable([
    'publication_classe_id',
    'inscription_id',
    'resultat_id',
    'document_id',
    'bulletin_id',
    'contenu',
    'courant',
])]
class ResultatPublie extends Model
{
    /** @use HasFactory<ResultatPublieFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'resultats_publies';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'contenu' => 'array',
            'courant' => 'boolean',
        ];
    }

    /** @return BelongsTo<PublicationClasse, $this> */
    public function publicationClasse(): BelongsTo
    {
        return $this->belongsTo(PublicationClasse::class);
    }

    /** @return BelongsTo<Inscription, $this> */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /** @return BelongsTo<Resultat, $this> */
    public function resultat(): BelongsTo
    {
        return $this->belongsTo(Resultat::class);
    }

    /** @return BelongsTo<Document, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /** @return BelongsTo<Document, $this> */
    public function bulletin(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'bulletin_id');
    }

    /**
     * La dernière publication seulement : suspendue ou retirée, elle ne laisse pas réapparaître une version plus ancienne.
     *
     * @param  Builder<self>  $requete
     */
    public static function visibles(Builder $requete): Builder
    {
        return $requete->where($requete->qualifyColumn('courant'), true)->whereRelation('publicationClasse', 'statut', EtatPublication::Publiee);
    }

    protected static function booted(): void
    {
        static::updating(function (self $resultat): void {
            if (array_diff(array_keys($resultat->getDirty()), ['courant', 'updated_at']) !== []) {
                throw new LogicException('Un résultat publié est figé : publiez une nouvelle version.');
            }
        });
    }
}
