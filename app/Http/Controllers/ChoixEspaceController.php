<?php

namespace App\Http\Controllers;

use App\Support\Autorisation\Espaces;
use App\Support\Navigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Point d'entrée de l'application (« / ») : choix de l'espace après la connexion (maquette 2).
 * Seuls les espaces ouverts au compte sont proposés ; s'il n'en a qu'un, il y va directement.
 */
class ChoixEspaceController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $compte = $request->user();
        $ouverts = Espaces::pour($compte);
        $espaces = array_values(array_filter(
            Navigation::espaces(),
            fn (array $espace): bool => in_array($espace['cle'], $ouverts, true),
        ));

        // Compte sans rôle : rien à ouvrir (SEC-001).
        abort_if($espaces === [], 403);

        if (count($espaces) === 1) {
            return redirect()->route($espaces[0]['route']);
        }

        return view('espaces.acces.choix-espace', ['nom' => $compte->name, 'espaces' => $espaces]);
    }
}
