<?php

namespace App\Http\Requests\Acces;

use Illuminate\Foundation\Http\FormRequest;

/** Forme des saisies de la connexion ; la vérification est dans l'Action SeConnecter. */
class ConnexionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'identifiant' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'identifiant.required' => 'Saisissez votre identifiant.',
            'password.required' => 'Saisissez votre mot de passe.',
        ];
    }
}
