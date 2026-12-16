<?php

use App\Http\Controllers\Administration\AccueilController;
use App\Http\Controllers\Administration\NotesController;
use App\Livewire\Administration\Publication\PreparerPublication;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'espace administration (chargées par routes/web.php, préfixe /administration).
| Chaque route protégée passe par le middleware 'auth' ET par une Policy
| (contrôle côté serveur, SEC-002).
|
| MAQUETTES (lot 0) : les routes ci-dessous affichent des données de démonstration,
| sans 'auth' ni Policy. À protéger avant toute donnée réelle.
*/

Route::get('/', AccueilController::class)->name('accueil');

Route::get('/notes', [NotesController::class, 'index'])->name('notes.index');
Route::get('/notes/{classe}', [NotesController::class, 'show'])->name('notes.show');

Route::get('/publication', PreparerPublication::class)->name('publication.index');
