<?php

namespace App\Actions\Deliberations;

use App\Actions\Concerns\RefuseOperation;
use App\Enums\PorteeCalcul;
use App\Models\Calcul;
use App\Models\RegleProgression;
use App\Models\Resultat;
use App\Models\User;
use App\Models\VersionProgression;
use App\Support\Autorisation\Autorisation;
use App\Support\Deliberations\Propositions;
use Illuminate\Support\Collection;

/** Essaie des règles sur des résultats annuels existants, sans rien enregistrer (décision 0013, § 3). */
final class EssayerProgression
{
    use RefuseOperation;

    /** @return Collection<int, array{resultat: Resultat, regle: ?RegleProgression, explication: ?list<array<string, mixed>>}> */
    public function executer(User $auteur, VersionProgression $version, Calcul $calcul): Collection
    {
        Autorisation::exigerPartout($auteur, 'configuration.modifier_parametres');
        Autorisation::exiger($auteur, 'resultats.consulter', $calcul);

        if ($calcul->portee !== PorteeCalcul::Annee) {
            $this->refuser('calcul', 'Choisissez les résultats d’une année.');
        }

        $manque = Propositions::manque($version, $calcul);

        return $manque === null ? Propositions::pour($version, $calcul) : $this->refuser('classement', $manque);
    }
}
