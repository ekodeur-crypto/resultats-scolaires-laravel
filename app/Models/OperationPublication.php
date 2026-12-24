<?php

namespace App\Models;

use App\Enums\TypeOperationPublication;
use App\Models\Concerns\LectureSeule;
use Database\Factories\OperationPublicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Étape de l’historique d’une publication (F-PUB-007, F-AUD-005, RB-PUB-004). */
#[Fillable([
    'publication_classe_id',
    'type',
    'motif',
    'auteur_id',
    'date',
])]
class OperationPublication extends Model
{
    /** @use HasFactory<OperationPublicationFactory> */
    use HasFactory, LectureSeule;

    protected $table = 'operations_publications';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TypeOperationPublication::class,
            'date' => 'datetime',
        ];
    }

    /** @return BelongsTo<PublicationClasse, $this> */
    public function publicationClasse(): BelongsTo
    {
        return $this->belongsTo(PublicationClasse::class);
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }
}
