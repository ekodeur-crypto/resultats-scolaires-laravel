<?php

namespace App\Models;

use App\Enums\ModeChangement;
use App\Enums\StatutChangement;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ChangementClasseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Changement de classe, historisé avec son motif (F-ELE-006, RB-ELE-007). */
#[Fillable([
    'inscription_id',
    'ancienne_id',
    'nouvelle_id',
    'date_effet',
    'motif',
    'mode',
    'statut',
    'traite_le',
])]
class ChangementClasse extends Model
{
    /** @use HasFactory<ChangementClasseFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'changements_classe';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date_effet' => 'date',
            'mode' => ModeChangement::class,
            'statut' => StatutChangement::class,
            'traite_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<Inscription, $this> */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function ancienne(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
    }

    /** @return BelongsTo<ClasseAnnuelle, $this> */
    public function nouvelle(): BelongsTo
    {
        return $this->belongsTo(ClasseAnnuelle::class);
    }
}
