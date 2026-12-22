<?php

namespace App\Actions\Pedagogie;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Models\Classe;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Crée ou modifie une classe permanente (F-CFG-002, MCD H4). Les années déjà ouvertes gardent leur niveau et leur
 * série, copiés dans la classe annuelle (RB-CFG-002).
 */
final class EnregistrerClasse
{
    use EnregistreAvecAudit;

    /** @param  array{niveau_id: int, serie_id?: ?int, code: string, nom: string}  $donnees */
    public function executer(User $auteur, array $donnees, ?Classe $classe = null): Classe
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_classes');
        $classe ??= new Classe;
        $niveau = (int) ($donnees['niveau_id'] ?? 0);

        $valides = Validator::make($donnees + ['serie_id' => null], [
            'niveau_id' => ['required', 'integer', Rule::exists('niveaux', 'id')->where('actif', true)],
            'serie_id' => ['nullable', 'integer', Rule::exists('series', 'id')->where('actif', true),
                Rule::exists('niveaux_series', 'serie_id')->where('niveau_id', $niveau)],
            'code' => ['required', 'string', 'max:30', new NonPris($classe, 'code')],
            'nom' => ['required', 'string', 'max:120'],
        ], ['serie_id.exists' => 'Cette série n’est pas proposée dans ce niveau.'])->validate();

        $this->enregistrer($auteur, $classe, $valides, 'configuration.configurer_classes');

        return $classe;
    }
}
