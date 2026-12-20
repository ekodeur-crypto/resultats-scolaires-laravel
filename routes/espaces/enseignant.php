<?php

use App\Http\Controllers\Enseignant\ClassesController;
use App\Livewire\Enseignant\Appreciations\SaisirAppreciations;
use App\Livewire\Enseignant\Notes\SaisirNotes;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'espace enseignant (chargées par routes/web.php, préfixe /enseignant).
| Chaque route protégée passe par le middleware 'auth' ET par une Policy
| (contrôle côté serveur, SEC-002).
|
| MAQUETTES (lot 0) : les routes ci-dessous affichent des données de démonstration,
| sans 'auth' ni Policy. À protéger avant toute donnée réelle.
*/

Route::get('/', ClassesController::class)->name('classes.index');

Route::get('/saisie', fn () => redirect()->route('enseignant.saisie.show', '5e-b'))->name('saisie.index');
Route::get('/saisie/{classe}', SaisirNotes::class)->name('saisie.show');

Route::get('/appreciations', SaisirAppreciations::class)->name('appreciations.index');
