<?php

namespace App\Actions\Concerns;

use Illuminate\Validation\ValidationException;

/** Refus d'une opération avec un message pour l'utilisateur (CF-001 § 5.4). */
trait RefuseOperation
{
    private function refuser(string $champ, string $message): never
    {
        throw ValidationException::withMessages([$champ => $message]);
    }
}
