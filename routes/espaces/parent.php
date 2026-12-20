<?php

use App\Http\Controllers\Parent\DocumentsController;
use App\Http\Controllers\Parent\EnfantsController;
use App\Http\Controllers\Parent\NotificationsController;
use App\Http\Controllers\Parent\ResultatsController;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'espace parent (chargées par routes/web.php, préfixe /parent).
| Chaque route protégée passe par le middleware 'auth' ET par une Policy
| (contrôle côté serveur, SEC-002).
|
| MAQUETTES (lot 0) : les routes ci-dessous affichent des données de démonstration,
| sans 'auth' ni Policy. À protéger avant toute donnée réelle.
| L'enfant est désigné par un identifiant d'URL : en vrai il est TOUJOURS vérifié contre les enfants
| associés au parent connecté (SEC-003) ; sans identifiant, on prend le premier enfant.
*/

Route::get('/', EnfantsController::class)->name('enfants');
Route::get('/resultats/{enfant?}', [ResultatsController::class, 'show'])->name('resultats');
Route::get('/documents/{enfant?}', [DocumentsController::class, 'show'])->name('documents');
Route::get('/notifications', NotificationsController::class)->name('notifications');
