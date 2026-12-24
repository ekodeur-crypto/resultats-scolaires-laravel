<?php

namespace App\Models;

use App\Enums\OperationCritique;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ReglageSauvegardeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Réglage des sauvegardes : une seule ligne ; sans elle, les valeurs de départ (RB-SAU-001, décision 0016, V5). */
#[Fillable([
    'actives',
    'heure',
    'nombre_gardees',
    'operations',
])]
class ReglageSauvegarde extends Model
{
    /** @use HasFactory<ReglageSauvegardeFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'reglages_sauvegardes';

    protected $attributes = ['actives' => true, 'heure' => '02:00', 'nombre_gardees' => 30, 'operations' => '[]'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'actives' => 'boolean',
            'nombre_gardees' => 'integer',
            'operations' => AsEnumCollection::of(OperationCritique::class),
        ];
    }

    public static function actuel(): self
    {
        return self::query()->first() ?? new self;
    }

    public function precede(OperationCritique $operation): bool
    {
        return $operation->obligatoire() || $this->operations->contains($operation);
    }
}
