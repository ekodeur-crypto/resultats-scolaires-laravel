<?php

namespace App\Models;

use App\Enums\ResultatOperation;
use App\Models\Concerns\LectureSeule;
use Database\Factories\RestaurationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Restauration tentée : auteur, date, motif et résultat (RB-SAU-006). Sans auteur : faite depuis le serveur. */
#[Fillable([
    'sauvegarde_id',
    'copie_id',
    'auteur_id',
    'date',
    'motif',
    'resultat',
    'erreur',
])]
class Restauration extends Model
{
    /** @use HasFactory<RestaurationFactory> */
    use HasFactory, LectureSeule;

    protected $table = 'restaurations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'resultat' => ResultatOperation::class,
        ];
    }

    /** @return BelongsTo<Sauvegarde, $this> */
    public function sauvegarde(): BelongsTo
    {
        return $this->belongsTo(Sauvegarde::class);
    }

    /** @return BelongsTo<Sauvegarde, $this> */
    public function copie(): BelongsTo
    {
        return $this->belongsTo(Sauvegarde::class, 'copie_id');
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }
}
