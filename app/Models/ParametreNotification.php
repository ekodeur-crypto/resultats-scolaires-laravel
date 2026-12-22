<?php

namespace App\Models;

use App\Enums\Canal;
use App\Enums\Declencheur;
use App\Enums\Destinataire;
use App\Models\Concerns\NonSupprimable;
use Database\Factories\ParametreNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Quel événement prévient qui, par quel canal (RB-COM-001, RB-COM-002). Les envois relèvent du lot 9. */
#[Fillable([
    'declencheur',
    'destinataire',
    'canal',
    'actif',
])]
class ParametreNotification extends Model
{
    /** @use HasFactory<ParametreNotificationFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'parametres_notifications';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'declencheur' => Declencheur::class,
            'destinataire' => Destinataire::class,
            'canal' => Canal::class,
            'actif' => 'boolean',
        ];
    }
}
