<?php

namespace App\Actions\Concerns;

/** Règles communes aux dossiers élève, parent et enseignant (classe « Personne » du MCD). */
trait SaisitPersonne
{
    /** @return array<string, list<string>> */
    private static function reglesPersonne(): array
    {
        return [
            'nom' => ['required', 'string', 'max:120'],
            'prenoms' => ['required', 'string', 'max:120'],
            'telephone' => ['nullable', 'regex:/^\+?[0-9 ]{8,16}$/D'],
            'courriel' => ['nullable', 'email:rfc', 'max:190'],
            'adresse' => ['nullable', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    private static function messagesPersonne(): array
    {
        return [
            'telephone.regex' => 'Le téléphone s’écrit comme +228 90 00 00 00.',
            'telephone_secondaire.regex' => 'Le téléphone s’écrit comme +228 90 00 00 00.',
        ];
    }
}
