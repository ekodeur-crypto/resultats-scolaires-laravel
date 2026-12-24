<?php

namespace App\Models;

use App\Enums\TypeDocument;
use App\Models\Concerns\LectureSeule;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Document officiel : son contenu est figé, une correction crée une nouvelle version (RB-DOC-004, RB-DOC-005, RB-DOC-007). */
#[Fillable([
    'type',
    'inscription_id',
    'periode_id',
    'resultat_id',
    'version',
    'contenu',
    'empreinte',
    'genere_par_id',
    'genere_le',
])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory, LectureSeule;

    protected $table = 'documents';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TypeDocument::class,
            'version' => 'integer',
            'genere_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<Inscription, $this> */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /** @return BelongsTo<Periode, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /** @return BelongsTo<Resultat, $this> */
    public function resultat(): BelongsTo
    {
        return $this->belongsTo(Resultat::class);
    }

    /** @return BelongsTo<User, $this> */
    public function generePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'genere_par_id');
    }

    /** Vrai si le contenu est celui qui a été produit. */
    public function estIntact(): bool
    {
        return hash_equals($this->empreinte, hash('sha256', $this->contenu));
    }

    /** @return array<string, mixed> */
    public function donnees(): array
    {
        return json_decode($this->contenu, true, flags: JSON_THROW_ON_ERROR);
    }
}
