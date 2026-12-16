@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen">
        @php($contexte = \App\Support\DonneesDemoEnseignant::contexte())

        <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-30 focus:rounded-md focus:bg-surface focus:px-4 focus:py-2">
            Aller au contenu
        </a>

        {{-- Barre latérale : 240 px, écrans larges --}}
        <aside class="fixed inset-y-0 left-0 z-10 hidden w-60 flex-col border-r border-line bg-surface p-3 lg:flex">
            <div class="flex h-10 items-center gap-2 px-2">
                <img src="{{ asset('images/logo-cs2a.png') }}" alt="" class="size-7">
                <span class="text-sm font-semibold">CS2A</span>
            </div>
            @include('layouts.menu-enseignant')
        </aside>

        <div class="lg:pl-60">
            {{-- Barre haute : 56 px --}}
            <header class="flex h-14 items-center justify-between border-b border-line bg-surface px-4 lg:justify-end lg:px-8">
                <details class="relative lg:hidden">
                    <summary class="flex h-10 cursor-pointer list-none items-center gap-2 rounded-md px-2 text-sm font-medium">
                        <img src="{{ asset('images/logo-cs2a.png') }}" alt="" class="size-7">
                        Menu
                    </summary>
                    <div class="absolute left-0 top-12 z-20 flex max-h-[80vh] w-64 flex-col overflow-y-auto rounded-lg border border-line bg-surface p-3 shadow-flotte">
                        @include('layouts.menu-enseignant')
                    </div>
                </details>

                <div class="flex items-center gap-3 text-[13px] text-text-muted">
                    <span>Année {{ $contexte['annee'] }}</span>
                    <x-ui.badge class="border border-line">Démo</x-ui.badge>
                </div>
            </header>

            <main id="contenu" class="p-4 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
