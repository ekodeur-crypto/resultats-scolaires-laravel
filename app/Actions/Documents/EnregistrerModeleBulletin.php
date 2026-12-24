<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Enums\TypeDocument;
use App\Models\Matiere;
use App\Models\ModeleDocument;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Bulletins\MiseEnPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Enregistre le modèle du bulletin réglé dans l'éditeur (F-DOC-001, F-CFG-005, décision 0017). Chaque enregistrement est
 * une nouvelle version ; les bulletins déjà produits gardent la leur (RB-CFG-002, RB-DOC-004).
 */
final class EnregistrerModeleBulletin
{
    use EnregistreAvecAudit;

    /** @param  array{intitule: string, signataire_fonction?: ?string, signataire_nom?: ?string, mise: array<string, mixed>}  $donnees */
    public function executer(User $auteur, array $donnees): ModeleDocument
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_bulletins');

        $libelle = ['required', 'string', 'max:80'];
        $valides = Validator::make($donnees, [
            'intitule' => ['required', 'string', 'max:120'],
            'signataire_fonction' => ['nullable', 'string', 'max:120'],
            'signataire_nom' => ['nullable', 'string', 'max:120'],
            'mise' => ['required', 'array'],
            'mise.couleur' => ['nullable', 'hex_color', 'size:7'],
            'mise.blocs' => ['required', 'array', 'max:40'],
            'mise.blocs.*.titre' => ['nullable', 'string', 'max:200'],
            'mise.blocs.*.texte' => ['nullable', 'string', 'max:1000'],
            'mise.colonnes' => ['required', 'array'],
            'mise.colonnes.*.libelle' => ['required', 'string', 'max:40'],
            'mise.groupes' => ['present', 'array', 'max:20'],
            'mise.groupes.*.libelle' => $libelle,
            'mise.groupes.*.matieres' => ['array'],
            'mise.groupes.*.matieres.*' => ['integer', 'distinct', Rule::exists(Matiere::class, 'id')],
            'mise.seuils' => ['present', 'array', 'max:20'],
            'mise.seuils.*.minimum' => ['bail', 'required', 'regex:/^(1?\d|20)([.,]\d{1,2})?$/D', 'not_regex:/^20[.,]0*[1-9]/', 'distinct'],
            'mise.seuils.*.libelle' => ['required', 'string', 'max:40'],
            'mise.rubriques' => ['present', 'array', 'max:20'],
            'mise.rubriques.*.libelle' => $libelle,
            'mise.distinctions' => ['present', 'array', 'max:20'],
            'mise.distinctions.*.libelle' => $libelle,
        ], [
            'intitule.required' => 'Indiquez le titre du bulletin.',
            'mise.couleur' => 'Écrivez la couleur comme #1265B5.',
            'mise.*.*.libelle.required' => 'Indiquez un nom, ou retirez cette ligne.',
            'mise.*.*.libelle.max' => 'Ce nom est trop long.',
            'mise.groupes.*.matieres.*.distinct' => 'Une matière est dans deux groupes.',
            'mise.seuils.*.minimum' => 'Indiquez une moyenne entre 0 et 20, une seule fois.',
        ])->validate();

        return DB::transaction(function () use ($auteur, $valides, $donnees): ModeleDocument {
            $versions = ModeleDocument::query()->where('type', TypeDocument::Bulletin)->lockForUpdate()->get();
            $versions->where('actif', true)->each(fn (ModeleDocument $m) => $m->update(['actif' => false]));
            $modele = new ModeleDocument(['type' => TypeDocument::Bulletin, 'version' => 1 + (int) $versions->max('version'), 'actif' => true]);
            $this->enregistrer($auteur, $modele, [
                'intitule' => $valides['intitule'], 'signataire_fonction' => $valides['signataire_fonction'] ?? null, 'signataire_nom' => $valides['signataire_nom'] ?? null,
                'mise_en_page' => MiseEnPage::normaliser($donnees['mise']),
            ], 'configuration.configurer_bulletins');

            return $modele;
        });
    }
}
