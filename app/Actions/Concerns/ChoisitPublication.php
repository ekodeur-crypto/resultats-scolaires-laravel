<?php

namespace App\Actions\Concerns;

use App\Models\AnneeScolaire;
use App\Models\ClasseAnnuelle;
use App\Models\Examen;
use App\Models\Periode;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Publication\ControlePublication;
use App\Support\Resultats\SourceCalcul;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

/** Périmètre d'une publication : quoi, pour quelles classes, pour quels élèves (F-PUB-005, RB-PUB-002). */
trait ChoisitPublication
{
    use ModifieAnnee;

    /**
     * @param  list<int>  $classes
     * @param  array{avec_rang?: bool, avec_decision?: bool, inscriptions?: ?list<int>}  $options
     * @return Collection<int, ControlePublication> un contrôle par classe
     */
    private function controler(User $auteur, string $permission, Examen|Periode|AnneeScolaire $source, array $classes, array $options): Collection
    {
        $classes = array_values(array_unique($classes));
        $eleves = isset($options['inscriptions']) ? array_values(array_unique($options['inscriptions'])) : null;
        $choix = SourceCalcul::de($source);

        if ($classes === [] || $eleves === []) {
            $this->refuser('classes', 'Choisissez au moins une classe et un élève.');
        }

        if (($options['avec_decision'] ?? false) && ! $source instanceof AnneeScolaire) {
            $this->refuser('avec_decision', 'Les décisions se publient avec les résultats de l’année.');
        }

        $trouvees = Autorisation::limiter(ClasseAnnuelle::query(), $auteur, $permission)
            ->where('annee_scolaire_id', $choix->anneeId)->whereKey($classes)->orderBy('id')->get();

        if ($trouvees->count() !== count($classes)) {
            throw new AuthorizationException('Vous n’avez pas ce droit ici.');
        }

        $controles = $trouvees->map(fn (ClasseAnnuelle $c): ControlePublication => ControlePublication::lire(
            $choix, $c, $options['avec_rang'] ?? true, $options['avec_decision'] ?? false, $eleves));

        if ($eleves !== null && $controles->every(fn (ControlePublication $c): bool => $c->calcul !== null)
            && ($controles->sum(fn (ControlePublication $c): int => $c->resultats->count()) !== count($eleves)
                || $controles->contains(fn (ControlePublication $c): bool => $c->resultats->isEmpty()))) {
            $this->refuser('inscriptions', 'Chaque élève choisi doit avoir un résultat dans une des classes choisies, et chaque classe au moins un élève.');
        }

        return $controles;
    }
}
