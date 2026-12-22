<?php

use App\Http\Controllers\Enseignant\ClassesController;
use App\Livewire\Enseignant\Appreciations\SaisirAppreciations;
use App\Livewire\Enseignant\Notes\SaisirNotes;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'espace enseignant (chargées par routes/web.php, préfixe /enseignant).
| routes/web.php exige déjà un compte connecté, actif, et le rôle de l'espace.
|
| MAQUETTES : les pages affichent encore des données de démonstration.
| Une nouvelle route s'ajoute aussi à PermissionsPages, sinon elle est refusée (SEC-001, SEC-002).
*/

Route::get('/', ClassesController::class)->name('classes.index');

Route::get('/saisie', fn () => redirect()->route('enseignant.saisie.show', '5e-b'))->name('saisie.index');
Route::get('/saisie/{classe}', SaisirNotes::class)->name('saisie.show');

Route::get('/appreciations', SaisirAppreciations::class)->name('appreciations.index');
