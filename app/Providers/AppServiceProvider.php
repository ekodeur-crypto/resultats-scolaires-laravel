<?php

namespace App\Providers;

use App\Http\Middleware\AccesEspace;
use App\Http\Middleware\CompteActif;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Livewire ne rejoue que les middlewares qu'on lui déclare : sans cela, un compte désactivé
        // pourrait continuer à agir depuis une page déjà ouverte (SEC-002, SEC-007).
        Livewire::addPersistentMiddleware([CompteActif::class, AccesEspace::class]);
    }
}
