<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Note comprise entre 0 et le barème de l'épreuve, virgule ou point, deux décimales au plus (F-NOT-002, RB-NOT-002).
 *
 * La valeur reste du texte : la comparaison porte sur la partie entière et les décimales, jamais sur un float
 * (règles § 4). Une note vide n'est pas contrôlée ici : elle est « manquante », pas égale à zéro (RB-NOT-004).
 */
final class NoteSurBareme implements ValidationRule
{
    public function __construct(private readonly int $bareme) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^(\d{1,3})(?:[.,](\d{1,2}))?$/D', $value, $parties) !== 1) {
            $fail("Note entre 0 et {$this->bareme}.");

            return;
        }

        $entiere = (int) $parties[1];
        $decimales = (int) ($parties[2] ?? 0);

        if ($entiere > $this->bareme || ($entiere === $this->bareme && $decimales > 0)) {
            $fail("Note entre 0 et {$this->bareme}.");
        }
    }
}
