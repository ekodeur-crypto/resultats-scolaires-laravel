<?php

use App\Http\Controllers\Eleve\AccueilController;
use App\Http\Controllers\Eleve\HistoriqueController;
use App\Http\Controllers\Eleve\NotificationsController;
use App\Http\Controllers\Eleve\ResultatsController;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'espace élève (chargées par routes/web.php, préfixe /eleve).
| Chaque route protégée passe par le middleware 'auth' ET par une Policy
| (contrôle côté serveur, SEC-002).
|
| MAQUETTES (lot 0) : les routes ci-dessous affichent des données de démonstration,
| sans 'auth' ni Policy. À protéger avant toute donnée réelle.
| Aucune route ne porte d'identifiant d'élève : l'élève ne voit que ses propres résultats publiés (SEC-003).
*/

Route::get('/', AccueilController::class)->name('accueil');

Route::get('/resultats', [ResultatsController::class, 'index'])->name('resultats.index');
Route::get('/resultats/bulletin', [ResultatsController::class, 'bulletin'])->name('resultats.bulletin');

Route::get('/historique', HistoriqueController::class)->name('historique');

Route::get('/notifications', NotificationsController::class)->name('notifications.index');
