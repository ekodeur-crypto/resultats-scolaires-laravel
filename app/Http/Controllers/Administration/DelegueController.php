<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Support\Autorisation\Espaces;
use App\Support\Autorisation\MatricePermissions;
use App\Support\DonneesDemoDelegue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Accueil de l'administrateur délégué (maquette « Administrateur délégué · Accueil »), dans l'espace
 * Administration. Les permissions affichées sont les vraies ; les chiffres sont des données de démonstration.
 */
class DelegueController extends Controller
{
    public function __invoke(Request $request): View
    {
        $compte = $request->user();

        return view('espaces.administration.delegue.accueil', [
            'prenom' => Str::before($compte->name, ' '),
            'fonction' => Espaces::identite($compte, 'administration')['role'],
            'chiffres' => DonneesDemoDelegue::chiffres(),
            'permissions' => array_values(array_filter(
                MatricePermissions::descriptions(),
                fn (string $permission): bool => $compte->can($permission),
                ARRAY_FILTER_USE_KEY,
            )),
        ]);
    }
}
