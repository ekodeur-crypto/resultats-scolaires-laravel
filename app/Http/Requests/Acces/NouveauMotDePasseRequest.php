<?php

namespace App\Http\Requests\Acces;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Nouveau mot de passe saisi deux fois (maquette 5) : première connexion ou lien reçu. */
class NouveauMotDePasseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $actuel = $this->user()?->password;

        return [
            'password' => ['bail', 'required', 'string', 'confirmed', Password::defaults(), function (string $champ, string $valeur, callable $echec) use ($actuel): void {
                if ($actuel !== null && Hash::check($valeur, $actuel)) {
                    $echec('Choisissez un mot de passe différent du mot de passe provisoire.');
                }
            }],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'password.required' => 'Saisissez votre nouveau mot de passe.',
            'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['password' => 'mot de passe'];
    }
}
