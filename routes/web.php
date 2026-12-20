<?php

use App\Http\Controllers\ChoixEspaceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Points d'entrée de l'application
|--------------------------------------------------------------------------
|
| « / » est la page de choix de l'espace : c'est là qu'on arrive (et, au lot 1, là qu'on
| est redirigé après la connexion). Chaque espace a ensuite son fichier de routes, son
| préfixe d'URL et son préfixe de nom (voir docs/architecture.md) :
|
|   /administration  administration.*  routes/espaces/administration.php  gabarit layouts::administration
|   /enseignant      enseignant.*      routes/espaces/enseignant.php      gabarit layouts::enseignant
|   /eleve           eleve.*           routes/espaces/eleve.php           (lot 9)
|   /parent          parent.*          routes/espaces/parent.php          (lot 9)
|
| Les menus de ces espaces sont définis dans App\Support\Navigation.
*/

Route::get('/', ChoixEspaceController::class)->name('espaces');

// MAQUETTES (lot 0) : remplacées par la vraie authentification au lot 1.
Route::view('/connexion', 'auth.connexion')->name('connexion');
Route::view('/connexion/erreur', 'auth.connexion', ['erreur' => true])->name('connexion.erreur');
Route::view('/connexion/compte-desactive', 'auth.compte-desactive')->name('connexion.compte-desactive');
Route::get('/acces-refuse', fn () => abort(403))->name('acces-refuse');

Route::prefix('administration')->name('administration.')->group(base_path('routes/espaces/administration.php'));
Route::prefix('enseignant')->name('enseignant.')->group(base_path('routes/espaces/enseignant.php'));
Route::prefix('eleve')->name('eleve.')->group(base_path('routes/espaces/eleve.php'));
Route::prefix('parent')->name('parent.')->group(base_path('routes/espaces/parent.php'));
