<?php

namespace App\Actions\Deliberations;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Actions\Concerns\RefuseOperation;
use App\Enums\EffetDecision;
use App\Models\Decision;
use App\Models\OperationDecision;
use App\Models\TypeDecision;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Crée ou modifie une décision de l'école (F-DEL-002 : « les catégories exactes sont configurables »). */
final class EnregistrerTypeDecision
{
    use EnregistreAvecAudit, RefuseOperation;

    /** @param  array{libelle: string, effet: string, justification_obligatoire?: bool, ordre?: int, active?: bool}  $donnees */
    public function executer(User $auteur, array $donnees, ?TypeDecision $type = null): TypeDecision
    {
        Autorisation::exigerPartout($auteur, 'configuration.modifier_parametres');
        $type = $type?->fresh() ?? new TypeDecision;

        $valides = Validator::make($donnees, [
            'libelle' => ['required', 'string', 'max:120', Rule::unique('types_decisions', 'libelle')->ignore($type->id)],
            'effet' => ['required', Rule::enum(EffetDecision::class)],
            'justification_obligatoire' => ['sometimes', 'boolean'],
            'ordre' => ['sometimes', 'integer', 'between:1,1000'],
            'active' => ['sometimes', 'boolean'],
        ])->validate();

        // Renommer ou changer l'effet réécrirait des décisions ou des règles déjà validées (RB-CFG-002).
        $change = $type->exists && ($type->effet->value !== $valides['effet'] || $type->libelle !== trim($valides['libelle']));

        if ($change && $this->utilise($type)) {
            $this->refuser('libelle', 'Cette décision est déjà utilisée : désactivez-la et créez-en une autre.');
        }

        if ($type->exists && ! ($valides['active'] ?? $type->active) && $type->regles()->whereRelation('versionProgression', 'est_courante', true)->exists()) {
            $this->refuser('active', 'Une règle en vigueur propose cette décision : changez d’abord les règles.');
        }

        $this->enregistrer($auteur, $type, $valides, 'configuration.modifier_parametres');

        return $type;
    }

    private function utilise(TypeDecision $type): bool
    {
        return $type->regles()->whereHas('versionProgression', fn ($q) => $q->whereNotNull('validee_le'))->exists()
            || Decision::query()->where('choix_id', $type->id)->orWhere('proposition_id', $type->id)->exists()
            || OperationDecision::query()->where('type_decision_id', $type->id)->exists();
    }
}
