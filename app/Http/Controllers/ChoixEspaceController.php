<?php

namespace App\Http\Controllers;

use App\Support\DonneesDemo;
use App\Support\Navigation;
use Illuminate\Contracts\View\View;

/**
 * Point d'entrée de l'application (« / ») : choix de l'espace après la connexion
 * (maquette 2 du canevas). Le lien « Changer d'espace » de chaque barre latérale y revient.
 *
 * MAQUETTE : tous les espaces sont proposés. Au lot 1, seuls ceux auxquels l'utilisateur a droit
 * (rôles Spatie), et redirection directe s'il n'en a qu'un ou s'il a coché « Ouvrir directement ».
 */
class ChoixEspaceController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.acces.choix-espace', [
            'utilisateur' => DonneesDemo::contexte()['utilisateur'],
            'espaces' => Navigation::espaces(),
            'dernierUtilise' => 'administration',
        ]);
    }
}
