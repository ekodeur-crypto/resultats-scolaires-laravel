<?php

use App\Http\Controllers\Parent\DocumentsController;
use App\Http\Controllers\Parent\EnfantsController;
use App\Http\Controllers\Parent\NotificationsController;
use App\Http\Controllers\Parent\ResultatsController;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'espace parent (chargées par routes/web.php, préfixe /parent).
| routes/web.php exige déjà un compte connecté, actif, et le rôle de l'espace.
|
| MAQUETTES : les pages affichent encore des données de démonstration, sans Policy.
| Chaque route doit recevoir la sienne avant toute donnée réelle (SEC-002).
| L'enfant est désigné par un identifiant d'URL : en vrai il est TOUJOURS vérifié contre les enfants
| associés au parent connecté (SEC-003) ; sans identifiant, on prend le premier enfant.
*/

Route::get('/', EnfantsController::class)->name('enfants');
Route::get('/resultats/{enfant?}', [ResultatsController::class, 'show'])->name('resultats');
Route::get('/documents/{enfant?}', [DocumentsController::class, 'show'])->name('documents');
Route::get('/notifications', NotificationsController::class)->name('notifications');
