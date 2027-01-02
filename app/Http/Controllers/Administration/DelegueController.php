<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Livewire\Concerns\AnneeDeTravail;
use App\Models\ClasseAnnuelle;
use App\Models\Eleve;
use App\Models\EpreuveClasse;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\Espaces;
use App\Support\Autorisation\MatricePermissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Accueil de l'administrateur délégué : chiffres de son périmètre, et droits réellement accordés. */
class DelegueController extends Controller
{
    use AnneeDeTravail;

    public function __invoke(Request $request): View
    {
        $compte = $request->user();
        $annee = $this->anneeDeTravail();

        $chiffres = [
            ['libelle' => 'Élèves', 'valeur' => (string) Autorisation::limiter(Eleve::query(), $compte, 'eleves.consulter')->whereNull('fusionne_dans_id')->count()],
            ['libelle' => 'Classes', 'valeur' => (string) ($annee === null ? 0 : Autorisation::limiter(ClasseAnnuelle::query(), $compte, 'configuration.consulter')->where('annee_scolaire_id', $annee->id)->count())],
            ['libelle' => 'Notes à valider', 'valeur' => (string) Autorisation::limiter(EpreuveClasse::query(), $compte, 'notes.consulter')->where('statut_saisie', 'soumise')->count()],
        ];

        return view('espaces.administration.delegue.accueil', [
            'prenom' => Str::before($compte->name, ' '),
            'fonction' => Espaces::identite($compte, 'administration')['role'],
            'annee' => $annee?->intitule,
            'chiffres' => $chiffres,
            'permissions' => array_values(array_filter(
                MatricePermissions::descriptions(),
                fn (string $permission): bool => $compte->can($permission),
                ARRAY_FILTER_USE_KEY,
            )),
        ]);
    }
}
