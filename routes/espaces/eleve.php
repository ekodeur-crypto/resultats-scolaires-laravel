<?php

use App\Http\Controllers\Eleve\AccueilController;
use App\Http\Controllers\Eleve\HistoriqueController;
use App\Http\Controllers\Eleve\NotificationsController;
use App\Http\Controllers\Eleve\ResultatsController;
use App\Http\Controllers\TelechargementPublieController;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'espace élève (chargées par routes/web.php, préfixe /eleve).
| routes/web.php exige déjà un compte connecté, actif, et le rôle de l'espace.
|
| MAQUETTES : les pages affichent encore des données de démonstration.
| Une nouvelle route s'ajoute aussi à PermissionsPages, sinon elle est refusée (SEC-001, SEC-002).
| Aucune route ne porte d'identifiant d'élève : l'élève ne voit que ses propres résultats publiés (SEC-003).
*/

Route::get('/', AccueilController::class)->name('accueil');

Route::get('/resultats', [ResultatsController::class, 'index'])->name('resultats.index');
Route::get('/resultats/bulletin', [ResultatsController::class, 'bulletin'])->name('resultats.bulletin');

Route::get('/historique', HistoriqueController::class)->name('historique');

Route::get('/notifications', NotificationsController::class)->name('notifications.index');

Route::get('/documents/{type}/{resultat}', TelechargementPublieController::class)
    ->whereIn('type', ['bulletin', 'releve'])->whereNumber('resultat')->name('documents.telecharger');
