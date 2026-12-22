<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use Closure;
use Illuminate\Support\Str;

/** Champs communs à la création et à la modification d'un compte (F-ADM-002). */
trait SaisieCompte
{
    public string $nom = '';

    public string $identifiant = '';

    public string $courriel = '';

    public string $telephone = '';

    /**
     * @param  array<string, list<mixed>>  $autresRegles
     * @return array{name: string, identifiant: string, email: ?string, telephone: ?string}
     */
    private function validerCompte(?User $compte = null, array $autresRegles = []): array
    {
        foreach (['nom', 'identifiant', 'courriel', 'telephone'] as $champ) {
            $this->{$champ} = trim($this->{$champ});
        }

        $this->validate([
            'nom' => ['required', 'string', 'max:120'],
            'identifiant' => ['bail', 'required', 'string', 'min:3', 'max:190', 'regex:/^[A-Za-z0-9+][A-Za-z0-9@._+-]*$/', $this->libre('identifiant', $compte, 'Cet identifiant est déjà pris.')],
            'courriel' => ['bail', 'nullable', 'email:rfc', 'max:190', $this->libre('email', $compte, 'Ce courriel est déjà celui d’un autre compte.')],
            'telephone' => ['nullable', 'regex:/^\+?[0-9 ]{8,16}$/'],
            ...$autresRegles,
        ], [
            'nom.required' => 'Indiquez le nom complet.',
            'identifiant.required' => 'Indiquez l’identifiant de connexion.',
            'identifiant.regex' => 'L’identifiant ne contient que des lettres sans accent, des chiffres et les signes . - _ @ +',
            'courriel.email' => 'Ce courriel n’est pas valide.',
            'telephone.regex' => 'Le téléphone s’écrit comme +228 90 00 00 00.',
        ]);

        return [
            'name' => $this->nom,
            'identifiant' => $this->identifiant,
            'email' => $this->courriel === '' ? null : Str::lower($this->courriel),
            'telephone' => $this->telephone === '' ? null : $this->telephone,
        ];
    }

    /** Unicité sans tenir compte des majuscules : deux comptes ne peuvent pas être confondus (F-ADM-002). */
    private function libre(string $colonne, ?User $compte, string $message): Closure
    {
        return function (string $champ, string $valeur, Closure $echec) use ($colonne, $compte, $message): void {
            $pris = User::query()->whereRaw("lower({$colonne}) = ?", [Str::lower($valeur)])
                ->when($compte, fn ($q) => $q->whereKeyNot($compte->id))
                ->exists();

            if ($pris) {
                $echec($message);
            }
        };
    }
}
