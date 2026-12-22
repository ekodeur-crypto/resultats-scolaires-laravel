<?php

namespace App\Support\Eleves;

use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

/**
 * Inscriptions d'un élève, de la plus récente à la plus ancienne, limitées à ce que le lecteur peut voir (F-ELE-010,
 * SEC-003). Les résultats et les décisions s'y ajouteront avec leurs lots.
 */
final class ParcoursEleve
{
    /**
     * @return Collection<int, Inscription>
     *
     * @throws AuthorizationException
     */
    public static function pour(User $lecteur, Eleve $eleve): Collection
    {
        Autorisation::exiger($lecteur, 'eleves.consulter_historique', $eleve);

        return Autorisation::limiter($eleve->inscriptions()->getQuery(), $lecteur, 'eleves.consulter_historique')
            ->with(['anneeScolaire', 'classeAnnuelle.niveau', 'classeAnnuelle.serie', 'changementsClasse.ancienne', 'changementsClasse.nouvelle', 'depart', 'resultatsAnterieurs'])
            ->get()->sortByDesc('anneeScolaire.date_debut')->values();
    }
}
