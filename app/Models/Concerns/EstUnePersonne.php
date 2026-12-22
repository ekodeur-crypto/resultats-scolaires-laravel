<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Classe abstraite « Personne » du MCD : pas de table, ses attributs sont dans eleves, parents
 * et enseignants. Le compte est facultatif (MCD H1).
 */
trait EstUnePersonne
{
    /** @return BelongsTo<User, $this> */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function nomComplet(): string
    {
        return "{$this->prenoms} {$this->nom}";
    }
}
