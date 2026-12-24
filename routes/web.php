<?php

use App\Http\Controllers\ChoixEspaceController;
use App\Http\Controllers\ConnexionController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\MotDePasseOublieController;
use App\Http\Controllers\NouveauMotDePasseController;
use App\Http\Controllers\PremierMotDePasseController;
use App\Http\Middleware\AccesEspace;
use App\Http\Middleware\AccesPage;
use App\Http\Middleware\CompteActif;
use App\Http\Middleware\MotDePasseAChanger;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Points d'entrée de l'application
|--------------------------------------------------------------------------
|
| « / » est la page de choix de l'espace, où l'on arrive après la connexion. Tous les espaces
| demandent un compte connecté, actif, le rôle de l'espace, et la permission de la page
| (App\Support\Autorisation\PermissionsPages : une page absente de cette liste est refusée ;
| SEC-001, SEC-002, SEC-007). Chaque espace a ensuite son fichier de routes, son préfixe d'URL et son préfixe de nom (voir docs/architecture.md) :
|
|   /connexion        connexion, deconnexion, mot-de-passe.*
|   /administration  administration.*  routes/espaces/administration.php  gabarit layouts::administration
|   /enseignant      enseignant.*      routes/espaces/enseignant.php      gabarit layouts::enseignant
|   /eleve           eleve.*           routes/espaces/eleve.php           (lot 9)
|   /parent          parent.*          routes/espaces/parent.php          (lot 9)
|
| Les menus de ces espaces sont définis dans App\Support\Navigation.
*/

Route::middleware(['auth', CompteActif::class, 'auth.session'])->group(function (): void {
    Route::get('/mon-mot-de-passe', [PremierMotDePasseController::class, 'create'])->name('mot-de-passe.premier');
    Route::post('/mon-mot-de-passe', [PremierMotDePasseController::class, 'store'])->name('mot-de-passe.premier.store');
});

Route::middleware(['auth', CompteActif::class, 'auth.session', MotDePasseAChanger::class])->group(function (): void {
    Route::get('/', ChoixEspaceController::class)->name('espaces');

    // Guides : chaque page est contrôlée par App\Support\Documentation, selon les espaces du compte.
    Route::get('/documentation', [DocumentationController::class, 'index'])->name('documentation.index');
    Route::get('/documentation/{page}', [DocumentationController::class, 'show'])->name('documentation.page');

    foreach (['administration', 'enseignant', 'eleve', 'parent'] as $espace) {
        Route::prefix($espace)->name("{$espace}.")
            ->middleware([AccesEspace::class.":{$espace}", AccesPage::class])
            ->group(base_path("routes/espaces/{$espace}.php"));
    }
});

Route::post('/deconnexion', [ConnexionController::class, 'destroy'])->middleware('auth')->name('deconnexion');

Route::middleware('guest')->group(function (): void {
    Route::get('/connexion', [ConnexionController::class, 'create'])->name('connexion');
    Route::post('/connexion', [ConnexionController::class, 'store'])->name('connexion.store');
});

Route::get('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'create'])->name('mot-de-passe.oublie');
Route::post('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'store'])->middleware('throttle:6,1')->name('mot-de-passe.envoyer');
Route::get('/mot-de-passe-oublie/envoye', [MotDePasseOublieController::class, 'envoye'])->name('mot-de-passe.envoye');

Route::get('/nouveau-mot-de-passe/{jeton}', [NouveauMotDePasseController::class, 'create'])->name('mot-de-passe.nouveau');
Route::post('/nouveau-mot-de-passe', [NouveauMotDePasseController::class, 'store'])->middleware('throttle:6,1')->name('mot-de-passe.enregistrer');

Route::view('/connexion/compte-desactive', 'auth.compte-desactive')->name('connexion.compte-desactive');
Route::get('/acces-refuse', fn () => abort(403))->name('acces-refuse');
