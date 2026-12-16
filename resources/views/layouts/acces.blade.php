{{--
    Gabarit ACCÈS — pleine page blanche, sans menu (maquettes 1 à 6 du canevas) :
    choix de l'espace aujourd'hui ; connexion, mot de passe oublié, lien expiré au lot 1.

        ┌──────────────────────────────────────────────┐
        │ logo                         Démo  [action]  │  ← barre de 64 px, slot `actions`
        │                                              │
        │            contenu centré (max 520 px)       │
        │                                              │
        └──────────────────────────────────────────────┘

    @param  string|null  $title    titre de l'onglet
    @slot   actions                liens à droite de la barre (ex. « Se déconnecter »)
--}}
@props(['title' => null])

<x-layouts::app :title="$title" class="bg-surface">
    <div class="flex min-h-screen flex-col">
        <header class="flex h-16 shrink-0 items-center justify-between gap-4 px-4 sm:px-8">
            <img src="{{ asset('images/logo-cs2a.png') }}" alt="Logo CS2A" class="size-9 rounded-full object-cover">
            <div class="flex items-center gap-4">
                <x-ui.badge class="border border-line bg-surface">Démo</x-ui.badge>
                {{ $actions ?? '' }}
            </div>
        </header>

        <main id="contenu" class="flex flex-1 flex-col items-center justify-center px-6 pb-12">
            <div class="mb-18 w-full max-w-130">
                {{ $slot }}
            </div>
        </main>
    </div>
</x-layouts::app>
