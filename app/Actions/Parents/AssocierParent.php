<?php

namespace App\Actions\Parents;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Enums\LienParental;
use App\Enums\StatutAssociation;
use App\Models\AssociationParentale;
use App\Models\Eleve;
use App\Models\ParentEleve;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Associe un parent à un élève, ou corrige cette association (F-PAR-002, RB-PAR-001 à 003, RB-PAR-005). Elle donne accès
 * au dossier de l'élève : personne ne peut se l'accorder à lui-même (MP-001 § 3.5).
 */
final class AssocierParent
{
    use EnregistreAvecAudit, RefuseOperation;

    /** @param  array{lien: string, contact_principal?: bool}  $donnees */
    public function executer(User $auteur, ParentEleve $parent, Eleve $eleve, array $donnees): AssociationParentale
    {
        Autorisation::exiger($auteur, 'parents.associer', $eleve);

        $valides = Validator::make($donnees, [
            'lien' => ['required', Rule::enum(LienParental::class)],
            'contact_principal' => ['sometimes', 'boolean'],
        ])->validate();

        return DB::transaction(function () use ($auteur, $parent, $eleve, $valides): AssociationParentale {
            $dossier = Eleve::query()->lockForUpdate()->findOrFail($eleve->id);

            if (ParentEleve::query()->findOrFail($parent->id)->user_id === $auteur->id) {
                $this->refuser('parent', 'Vous ne pouvez pas vous associer vous-même à un élève.');
            }

            if ($dossier->fusionne_dans_id !== null) {
                $this->refuser('eleve', 'Ce dossier a été fusionné avec un autre.');
            }

            $actives = $dossier->associationsParentales()->where('statut', StatutAssociation::Active)->get();
            $association = $actives->firstWhere('parent_id', $parent->id);
            $operation = $association === null ? 'parents.associer' : 'parents.modifier_association';
            $association ??= new AssociationParentale([
                'parent_id' => $parent->id,
                'eleve_id' => $dossier->id,
                'statut' => StatutAssociation::Active,
                'debut' => today()->toDateString(),
            ]);

            // Un seul contact principal par élève.
            if ($valides['contact_principal'] ?? false) {
                $actives->where('contact_principal', true)->where('parent_id', '!=', $parent->id)
                    ->each(fn (AssociationParentale $autre) => $this->enregistrer($auteur, $autre, ['contact_principal' => false], 'parents.modifier_association'));
            }

            $this->enregistrer($auteur, $association, $valides, $operation);

            return $association;
        });
    }
}
