<?php

use App\Http\Controllers\ChoixEspaceController;
use App\Http\Controllers\ConnexionController;
use App\Http\Controllers\MotDePasseOublieController;
use App\Http\Middleware\AccesEspace;
use App\Http\Middleware\CompteActif;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Points d'entrée de l'application
|--------------------------------------------------------------------------
|
| « / » est la page de choix de l'espace, où l'on arrive après la connexion. Tous les espaces
| demandent un compte connecté, actif, et le rôle de l'espace (SEC-001, SEC-007). Chaque espace a ensuite son fichier de routes, son
| préfixe d'URL et son préfixe de nom (voir docs/architecture.md) :
|
|   /connexion        connexion, deconnexion, mot-de-passe.*  (mot de passe oublié : encore une maquette)
|   /administration  administration.*  routes/espaces/administration.php  gabarit layouts::administration
|   /enseignant      enseignant.*      routes/espaces/enseignant.php      gabarit layouts::enseignant
|   /eleve           eleve.*           routes/espaces/eleve.php           (lot 9)
|   /parent          parent.*          routes/espaces/parent.php          (lot 9)
|
| Les menus de ces espaces sont définis dans App\Support\Navigation.
*/

Route::middleware(['auth', CompteActif::class])->group(function (): void {
    Route::get('/', ChoixEspaceController::class)->name('espaces');

    foreach (['administration', 'enseignant', 'eleve', 'parent'] as $espace) {
        Route::prefix($espace)->name("{$espace}.")
            ->middleware(AccesEspace::class.":{$espace}")
            ->group(base_path("routes/espaces/{$espace}.php"));
    }
});

Route::post('/deconnexion', [ConnexionController::class, 'destroy'])->middleware('auth')->name('deconnexion');

Route::middleware('guest')->group(function (): void {
    Route::get('/connexion', [ConnexionController::class, 'create'])->name('connexion');
    Route::post('/connexion', [ConnexionController::class, 'store'])->name('connexion.store');
});

Route::get('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'create'])->name('mot-de-passe.oublie');
Route::post('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'store'])->name('mot-de-passe.envoyer');
Route::get('/mot-de-passe-oublie/envoye', [MotDePasseOublieController::class, 'envoye'])->name('mot-de-passe.envoye');

Route::view('/connexion/compte-desactive', 'auth.compte-desactive')->name('connexion.compte-desactive');
Route::get('/acces-refuse', fn () => abort(403))->name('acces-refuse');
