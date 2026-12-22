<?php

namespace App\Providers;

use App\Http\Middleware\AccesEspace;
use App\Http\Middleware\AccesPage;
use App\Http\Middleware\CompteActif;
use App\Http\Middleware\MotDePasseAChanger;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use App\Support\Autorisation\MatricePermissions;
use App\Support\Autorisation\PermissionsPages;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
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
        Livewire::addPersistentMiddleware([CompteActif::class, AuthenticateSession::class, MotDePasseAChanger::class, AccesEspace::class, AccesPage::class]);

        // Les permissions « module.action » passent toutes par Autorisation::peut() (décision 0004).
        // Les autres capacités (méthodes de Policy) suivent le chemin habituel de Laravel.
        Gate::before(function (User $compte, string $permission, array $arguments): ?bool {
            if (! MatricePermissions::existe($permission)) {
                return null;
            }

            $ressource = $arguments[0] ?? null;

            return ($ressource === null || $ressource instanceof Model)
                && Autorisation::peut($compte, $permission, $ressource);
        });

        ResetPassword::toMailUsing(fn (User $compte, string $jeton): MailMessage => (new MailMessage)
            ->subject('Choisir un nouveau mot de passe')
            ->greeting('Bonjour,')
            ->line('Vous avez demandé un nouveau mot de passe pour votre compte « '.$compte->identifiant.' ».')
            ->action('Choisir un mot de passe', route('mot-de-passe.nouveau', ['jeton' => $jeton, 'email' => $compte->email]))
            ->line('Ce lien reste valable '.config('auth.passwords.users.expire').' minutes. Si vous n’avez rien demandé, ignorez ce message.')
            ->salutation(config('app.name')));

        // Lien vers une page : affiché seulement si elle s'ouvrira. Ne remplace pas le contrôle de la route.
        Blade::if('page', fn (string $page): bool => PermissionsPages::autorise(auth()->user(), $page));
    }
}
