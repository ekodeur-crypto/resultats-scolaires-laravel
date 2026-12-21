<?php

namespace App\Http\Requests\Acces;

use Illuminate\Foundation\Http\FormRequest;

/** Saisie du formulaire « Mot de passe oublié » (maquette 3) : une adresse e-mail. */
class MotDePasseOublieRequest extends FormRequest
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
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => 'Saisissez votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail ne semble pas valide.',
        ];
    }
}
