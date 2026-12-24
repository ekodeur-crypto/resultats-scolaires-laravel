<?php

namespace App\Models;

use App\Enums\TypeDocument;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ModeleDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Modèle de bulletin, relevé, liste ou procès-verbal (détaillé au lot 8). */
#[Fillable([
    'type',
    'intitule',
    'signataire_fonction',
    'signataire_nom',
    'mentions',
    'gabarit',
    'mise_en_page',
    'version',
    'actif',
])]
class ModeleDocument extends Model
{
    /** @use HasFactory<ModeleDocumentFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'modeles_documents';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TypeDocument::class,
            'version' => 'integer',
            'actif' => 'boolean',
            'mise_en_page' => 'array',
        ];
    }
}
