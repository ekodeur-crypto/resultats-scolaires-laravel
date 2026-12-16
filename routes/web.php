<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
| Un fichier de routes par espace (voir docs/architecture.md).
| Les préfixes d'URL et de nom de route séparent les espaces.

Route::prefix('administration')->name('administration.')->group(base_path('routes/espaces/administration.php'));
Route::prefix('enseignant')->name('enseignant.')->group(base_path('routes/espaces/enseignant.php'));
Route::prefix('eleve')->name('eleve.')->group(base_path('routes/espaces/eleve.php'));
Route::prefix('parent')->name('parent.')->group(base_path('routes/espaces/parent.php'));
*/
Route::prefix('administration')->name('administration.')->group(function () {
    require __DIR__.'/espaces/administration.php';
});

Route::prefix('enseignant')->name('enseignant.')->group(function () {
    require __DIR__.'/espaces/enseignant.php';
});

Route::prefix('eleve')->name('eleve.')->group(function () {
    require __DIR__.'/espaces/eleve.php';
});

Route::prefix('parent')->name('parent.')->group(function () {
    require __DIR__.'/espaces/parent.php';
});
