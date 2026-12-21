<?php

namespace App\Http\Requests\Acces;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Saisies du formulaire de connexion (maquette 1).
 *
 * Contrôle de forme seulement : la vérification des identifiants, la limitation des tentatives
 * et le journal des connexions arrivent au lot 1 (SEC-001, F-AUD-001).
 */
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
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => 'Saisissez votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail ne semble pas valide.',
            'password.required' => 'Saisissez votre mot de passe.',
        ];
    }
}
