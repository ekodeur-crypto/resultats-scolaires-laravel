<?php

namespace App\Models;

use App\Enums\EvenementConnexion;
use App\Models\Concerns\LectureSeule;
use Database\Factories\JournalConnexionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Connexion, échec ou déconnexion. Lecture seule. */
#[Fillable([
    'user_id',
    'date',
    'identifiant_saisi',
    'evenement',
    'adresse_ip',
])]
class JournalConnexion extends Model
{
    /** @use HasFactory<JournalConnexionFactory> */
    use HasFactory, LectureSeule;

    protected $table = 'journaux_connexions';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'evenement' => EvenementConnexion::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
