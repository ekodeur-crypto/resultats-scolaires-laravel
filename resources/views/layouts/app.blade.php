{{--
    DOCUMENT DE BASE — le squelette HTML commun à TOUTES les pages.
    Ne s'utilise pas directement dans une page : il est enveloppé par un gabarit d'espace.

        layouts/app            ← ce fichier : <head>, polices, CSS/JS, Livewire, lien d'évitement
        ├── layouts/espace     ← coquille barre latérale + barre haute (administration, enseignant)
        │   ├── layouts/administration
        │   └── layouts/enseignant
        └── layouts/acces      ← pleine page sans menu (choix de l'espace, plus tard connexion)

    @livewireStyles / @livewireScripts sont écrits ici (et pas laissés à l'injection automatique)
    pour qu'Alpine soit chargé sur chaque page, même une page Blade sans composant Livewire :
    les composants ui (sélecteur, date, menu mobile) en ont besoin.
--}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body {{ $attributes->class('min-h-screen') }}>
        {{-- Lien d'évitement : premier élément atteint au clavier, mène au contenu (DESIGN.md § 7) --}}
        <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-surface focus:px-4 focus:py-2">
            Aller au contenu
        </a>

        {{ $slot }}

        <x-ui.toasts />

        @livewireScripts
    </body>
</html>
