{{--
    Gabarit CONNEXION — pages d'accès avant l'identification (maquettes 1, 3 et 4 du canevas
    « Refonte des écrans ») : connexion, mot de passe oublié, lien envoyé.

    Différence avec layouts/acces (choix de l'espace, après la connexion) : ici le logo est
    centré au-dessus d'une carte blanche posée sur le fond de page ; sur téléphone la carte
    occupe toute la largeur sous le logo.

        ┌──────────────────────────────┐
        │             logo             │
        │   Complexe Scolaire …        │
        │ ┌──────────────────────────┐ │
        │ │ carte (slot par défaut)  │ │  ← max 440 px sur ordinateur
        │ └──────────────────────────┘ │
        │          slot `pied`         │
        └──────────────────────────────┘

    @param  string|null  $title  titre de l'onglet
    @slot   pied                 petite mention sous la carte (facultatif)
--}}
@props(['title' => null])

<x-layouts::app :title="$title">
    <main id="contenu" class="flex min-h-screen flex-col items-center sm:justify-center sm:px-6 sm:py-12">
        <div class="flex w-full max-w-110 flex-1 flex-col sm:flex-none">
            <header class="flex flex-col items-center gap-2 px-6 pb-6 pt-10 sm:pt-0">
                <img src="{{ asset('images/logo-cs2a.png') }}" alt="Logo du Complexe Scolaire Anne &amp; Albert" class="size-14 rounded-full object-cover">
                <p class="text-[13px] text-text-muted">Complexe Scolaire Anne &amp; Albert</p>
            </header>

            <div class="flex flex-1 flex-col gap-6 bg-surface px-6 py-8 sm:flex-none sm:rounded-lg sm:p-8">
                {{ $slot }}
            </div>

            @isset($pied)
                <footer class="px-6 py-6 text-center text-xs text-text-muted">
                    {{ $pied }}
                </footer>
            @endisset
        </div>
    </main>
</x-layouts::app>
