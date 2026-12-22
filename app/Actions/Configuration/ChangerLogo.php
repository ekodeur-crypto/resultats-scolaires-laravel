<?php

namespace App\Actions\Configuration;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Models\Etablissement;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

/** Remplace le logo (F-CFG-001). L'ancien fichier reste : des documents déjà produits peuvent l'utiliser (RB-CFG-003). */
final class ChangerLogo
{
    use EnregistreAvecAudit;

    public function executer(User $auteur, UploadedFile $logo): Etablissement
    {
        Autorisation::exigerPartout($auteur, 'configuration.modifier_identite');

        // Pas de SVG : il peut contenir du script.
        Validator::make(['logo' => $logo], ['logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048']])->validate();

        $etablissement = Etablissement::query()->first();
        Validator::make(['etablissement' => $etablissement], ['etablissement' => ['required']], ['required' => 'Enregistrez d’abord le nom de l’établissement.'])->validate();

        $chemin = $logo->store('logos', 'public');

        try {
            $this->enregistrer($auteur, $etablissement, ['logo' => $chemin], 'configuration.modifier_identite');
        } catch (Throwable $erreur) {
            Storage::disk('public')->delete($chemin);

            throw $erreur;
        }

        return $etablissement;
    }
}
