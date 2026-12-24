<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Enums\TypeDocument;
use App\Models\ModeleDocument;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Règle l'intitulé, le signataire et les mentions d'un type de document. Chaque changement est une nouvelle version ;
 * les documents déjà produits gardent la leur (RB-CFG-002, RB-DOC-004).
 */
final class EnregistrerModele
{
    use EnregistreAvecAudit, RefuseOperation;

    /** @param  array{intitule: string, signataire_fonction?: ?string, signataire_nom?: ?string, mentions?: ?string}  $donnees */
    public function executer(User $auteur, TypeDocument $type, array $donnees): ModeleDocument
    {
        Autorisation::exigerPartout($auteur, 'documents.modifier_modeles');

        if ($type === TypeDocument::Bulletin) {
            $this->refuser('type', 'Le bulletin se règle dans son éditeur.');
        }
        $valides = Validator::make($donnees, [
            'intitule' => ['required', 'string', 'max:120'],
            'signataire_fonction' => ['nullable', 'string', 'max:120'],
            'signataire_nom' => ['nullable', 'string', 'max:120'],
            'mentions' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($auteur, $type, $valides): ModeleDocument {
            $versions = ModeleDocument::query()->where('type', $type)->lockForUpdate()->get();
            $versions->where('actif', true)->each(fn (ModeleDocument $m) => $m->update(['actif' => false]));
            $modele = new ModeleDocument(['type' => $type, 'version' => 1 + (int) $versions->max('version'), 'actif' => true]);
            $this->enregistrer($auteur, $modele, $valides, 'documents.modifier_modeles');

            return $modele;
        });
    }
}
