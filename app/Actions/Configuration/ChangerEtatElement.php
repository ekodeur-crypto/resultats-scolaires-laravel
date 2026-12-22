<?php

namespace App\Actions\Configuration;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Models\Bareme;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Serie;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Validation\ValidationException;

/** Active ou désactive un élément du catalogue : rien n'est supprimé (F-CFG-002, F-CFG-003, règles § 3). */
final class ChangerEtatElement
{
    use EnregistreAvecAudit;

    public function executer(User $auteur, Niveau|Serie|Classe|Matiere|Bareme $element, bool $actif): void
    {
        $permission = match ($element::class) {
            Niveau::class => 'configuration.configurer_niveaux',
            Serie::class => 'configuration.configurer_series',
            Classe::class => 'configuration.configurer_classes',
            Matiere::class => 'configuration.configurer_matieres',
            Bareme::class => 'configuration.configurer_baremes',
        };
        Autorisation::exigerPartout($auteur, $permission);
        $element->refresh();

        if (! $actif && ($element instanceof Niveau || $element instanceof Serie)
            && $element->classes()->where('actif', true)->exists()) {
            throw ValidationException::withMessages(['actif' => 'Désactivez d’abord ses classes.']);
        }

        if ($actif && $element instanceof Classe && (! $element->niveau->actif || $element->serie?->actif === false)) {
            throw ValidationException::withMessages(['actif' => 'Activez d’abord son niveau et sa série.']);
        }

        $this->enregistrer($auteur, $element, ['actif' => $actif], $permission);
    }
}
