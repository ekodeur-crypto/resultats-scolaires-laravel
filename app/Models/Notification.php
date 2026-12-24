<?php

namespace App\Models;

use App\Enums\Canal;
use App\Enums\Declencheur;
use App\Enums\EtatEnvoi;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Message reçu par une personne. Jamais de note ni de moyenne dans le texte (F-COM-001, RB-COM-001 à 004). */
#[Fillable([
    'destinataire_id',
    'declencheur',
    'eleve_id',
    'publication_classe_id',
    'canal',
    'titre',
    'texte',
    'etat',
    'envoyee_le',
    'lue_le',
])]
class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'notifications';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'declencheur' => Declencheur::class,
            'canal' => Canal::class,
            'etat' => EtatEnvoi::class,
            'envoyee_le' => 'datetime',
            'lue_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destinataire_id');
    }

    /** @return BelongsTo<Eleve, $this> */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    /** @return BelongsTo<PublicationClasse, $this> */
    public function publicationClasse(): BelongsTo
    {
        return $this->belongsTo(PublicationClasse::class);
    }
}
