<?php

use App\Http\Controllers\Parent\DocumentsController;
use App\Http\Controllers\Parent\EnfantsController;
use App\Http\Controllers\Parent\NotificationsController;
use App\Http\Controllers\Parent\ResultatsController;
use App\Http\Controllers\TelechargementPublieController;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'espace parent (chargées par routes/web.php, préfixe /parent).
| routes/web.php exige déjà un compte connecté, actif, et le rôle de l'espace.
|
| MAQUETTES : les pages affichent encore des données de démonstration.
| Une nouvelle route s'ajoute aussi à PermissionsPages, sinon elle est refusée (SEC-001, SEC-002).
| L'enfant est désigné par un identifiant d'URL : en vrai il est TOUJOURS vérifié contre les enfants
| associés au parent connecté (SEC-003) ; sans identifiant, on prend le premier enfant.
*/

Route::get('/', EnfantsController::class)->name('enfants');
Route::get('/resultats/{enfant?}', [ResultatsController::class, 'show'])->name('resultats');
Route::get('/documents/{enfant?}', [DocumentsController::class, 'show'])->name('documents');
Route::get('/notifications', NotificationsController::class)->name('notifications');

Route::get('/documents/{type}/{resultat}', TelechargementPublieController::class)
    ->whereIn('type', ['bulletin', 'releve'])->whereNumber('resultat')->name('documents.telecharger');
