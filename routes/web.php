<?php

use App\Http\Controllers\ChoixEspaceController;
use App\Http\Controllers\ConnexionController;
use App\Http\Controllers\MotDePasseOublieController;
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
|   /connexion        connexion, mot-de-passe.*  (maquettes : pas encore d'authentification, lot 1)
|   /administration  administration.*  routes/espaces/administration.php  gabarit layouts::administration
|   /enseignant      enseignant.*      routes/espaces/enseignant.php      gabarit layouts::enseignant
|   /eleve           eleve.*           routes/espaces/eleve.php           (lot 9)
|   /parent          parent.*          routes/espaces/parent.php          (lot 9)
|
| Les menus de ces espaces sont définis dans App\Support\Navigation.
*/

Route::get('/', ChoixEspaceController::class)->name('espaces');

Route::get('/connexion', [ConnexionController::class, 'create'])->name('connexion');
Route::post('/connexion', [ConnexionController::class, 'store'])->name('connexion.store');

Route::get('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'create'])->name('mot-de-passe.oublie');
Route::post('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'store'])->name('mot-de-passe.envoyer');
Route::get('/mot-de-passe-oublie/envoye', [MotDePasseOublieController::class, 'envoye'])->name('mot-de-passe.envoye');

// MAQUETTES (lot 0) : remplacées par la vraie authentification au lot 1.
Route::view('/connexion/erreur', 'espaces.acces.connexion', ['erreur' => true])->name('connexion.erreur');
Route::view('/connexion/compte-desactive', 'auth.compte-desactive')->name('connexion.compte-desactive');
Route::get('/acces-refuse', fn () => abort(403))->name('acces-refuse');

Route::prefix('administration')->name('administration.')->group(base_path('routes/espaces/administration.php'));
Route::prefix('enseignant')->name('enseignant.')->group(base_path('routes/espaces/enseignant.php'));
Route::prefix('eleve')->name('eleve.')->group(base_path('routes/espaces/eleve.php'));
Route::prefix('parent')->name('parent.')->group(base_path('routes/espaces/parent.php'));
