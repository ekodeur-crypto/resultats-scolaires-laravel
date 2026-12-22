<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Valeur unique dans un petit catalogue, sans tenir compte des accents ni des majuscules : « 6e a » = « 6E A ». */
final class NonPris implements ValidationRule
{
    /** @param  Model  $modele  élément enregistré, ignoré dans la recherche s'il existe déjà */
    public function __construct(private readonly Model $modele, private readonly string $colonne) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $cle = self::cle((string) $value);

        $pris = $this->modele->newQuery()
            ->when($this->modele->exists, fn ($q) => $q->whereKeyNot($this->modele->getKey()))
            ->pluck($this->colonne)
            ->contains(fn (mixed $autre): bool => self::cle((string) $autre) === $cle);

        if ($pris) {
            $fail('Cette valeur est déjà utilisée.');
        }
    }

    private static function cle(string $valeur): string
    {
        return Str::lower(Str::ascii(Str::squish($valeur)));
    }
}
