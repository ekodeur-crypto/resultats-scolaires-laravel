<?php

namespace App\Http\Controllers\Administration;

use App\Enums\NiveauControle;
use App\Http\Controllers\Controller;
use App\Support\DonneesDemoEtablissement;
use Illuminate\Contracts\View\View;

/**
 * Années scolaires, promotions et vérifications avant clôture. MAQUETTE : données de démonstration.
 * La création d'une année est un composant Livewire (CreerAnnee).
 *
 * Une année clôturée reste consultable mais n'est plus modifiable ; ses résultats, bulletins et décisions
 * sont conservés. Les élèves ne changent pas de classe automatiquement : les promotions sont appliquées
 * séparément, à partir de décisions finales validées (règles § 3).
 * Avant les vraies données : middleware 'auth' + Policy ; la clôture exige une permission dédiée (SEC-004),
 * une Action en transaction et une écriture au journal d'audit (RB-AUD-002).
 */
class AnneesController extends Controller
{
    public function index(): View
    {
        return view('espaces.administration.annees.index', [
            'annees' => DonneesDemoEtablissement::annees(),
        ]);
    }

    public function promotions(): View
    {
        return view('espaces.administration.annees.promotions', [
            'classes' => DonneesDemoEtablissement::promotions(),
        ]);
    }

    public function cloture(string $annee): View
    {
        $fiche = DonneesDemoEtablissement::annee($annee);
        abort_if($fiche === null, 404);

        $controles = DonneesDemoEtablissement::controlesCloture();

        return view('espaces.administration.annees.cloture', [
            'annee' => $fiche,
            'controles' => $controles,
            'bloquants' => count(array_filter($controles, fn (array $c): bool => $c['niveau'] === NiveauControle::Bloquant)),
        ]);
    }
}
