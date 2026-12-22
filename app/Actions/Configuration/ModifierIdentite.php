<?php

namespace App\Actions\Configuration;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Models\Etablissement;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;

/** Nom, coordonnées et couleurs de l'établissement ; crée la fiche la première fois (F-CFG-001, F-ADM-001, REC-001). */
final class ModifierIdentite
{
    use EnregistreAvecAudit;

    /** @param  array<string, ?string>  $donnees  colonnes de etablissements, sans le logo (ChangerLogo) */
    public function executer(User $auteur, array $donnees): Etablissement
    {
        Autorisation::exigerPartout($auteur, 'configuration.modifier_identite');

        $valides = Validator::make($donnees, [
            'nom' => ['required', 'string', 'max:160'],
            'sigle' => ['nullable', 'string', 'max:20'],
            'adresse' => ['nullable', 'string', 'max:200'],
            'telephone' => ['nullable', 'regex:/^\+?[0-9 ]{8,16}$/'],
            'courriel' => ['nullable', 'email:rfc', 'max:190'],
            'chef_etablissement' => ['nullable', 'string', 'max:120'],
            'couleur_principale' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
            'couleur_secondaire' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
        ], [
            'nom.required' => 'Indiquez le nom de l’établissement.',
            'telephone.regex' => 'Le téléphone s’écrit comme +228 22 00 00 00.',
            'courriel.email' => 'Ce courriel n’est pas valide.',
            'couleur_principale.regex' => 'La couleur s’écrit comme #1265B5.',
            'couleur_secondaire.regex' => 'La couleur s’écrit comme #1265B5.',
        ])->validate();

        $etablissement = Etablissement::query()->firstOrNew();
        $this->enregistrer($auteur, $etablissement, $valides, 'configuration.modifier_identite');

        return $etablissement;
    }
}
