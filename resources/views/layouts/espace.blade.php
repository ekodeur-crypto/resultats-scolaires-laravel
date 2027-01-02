{{--
    COQUILLE D'ESPACE — la mise en page que toutes les pages de l'administration et de
    l'espace enseignant respectent (maquettes 7 à 15 du canevas) :

        ┌────────────┬──────────────────────────────────────────┐
        │  Barre     │ Barre haute (56 px) : année, badge Démo   │
        │  latérale  ├──────────────────────────────────────────┤
        │  (240 px)  │ <main id="contenu"> : p-8, la page        │
        │  logo      │   x-ui.entete-page (titre, actions)       │
        │  menu      │   contenu (cartes, tableaux…)             │
        │  ──────    │                                          │
        │  profil    │                                          │
        └────────────┴──────────────────────────────────────────┘

    Sous 1024 px (lg) la barre latérale disparaît : un bouton « Menu » dans la barre haute
    ouvre le même menu en tiroir (Alpine, x-trap pour garder le focus dedans).
    Sur grand écran, le bouton de la barre latérale la réduit aux icônes.

    Ne s'utilise pas directement dans une page : passer par x-layouts::administration ou
    x-layouts::enseignant, qui fournissent le menu et l'utilisateur.

    @param  string|null  $title        titre de l'onglet
    @param  array        $menu         groupes de liens (App\Support\Navigation)
    @param  array        $utilisateur  ['nom', 'initiales', 'role']
    @param  string       $annee        année scolaire affichée dans la barre haute
--}}
@props(['title' => null, 'menu' => [], 'utilisateur', 'annee'])

<x-layouts::app :title="$title">
    <div
        x-data="{
            menuOuvert: false,
            menuReduit: false,
            {{-- L'animation ne sert qu'au clic : au chargement, la page doit être en place tout de suite --}}
            menuAnime: false,
            init() {
                this.menuReduit = localStorage.getItem('cs2a-menu-reduit') === '1';
            },
            basculerMenu() {
                this.menuAnime = true;
                this.menuReduit = ! this.menuReduit;
                localStorage.setItem('cs2a-menu-reduit', this.menuReduit ? '1' : '0');
            },
        }"
        @keydown.escape.window="menuOuvert = false"
    >

        {{-- Barre latérale fixe : écrans larges uniquement --}}
        <aside
            class="fixed inset-y-0 left-0 z-20 hidden border-r border-line bg-surface lg:flex lg:w-60"
            :class="{ 'lg:w-60': ! menuReduit, 'lg:w-[4.5rem]': menuReduit, 'transition-[width] duration-200': menuAnime }"
        >
            <x-layouts::parts.barre-laterale :menu="$menu" :utilisateur="$utilisateur" reductible />
        </aside>

        {{-- Tiroir du menu : téléphones et tablettes --}}
        <div x-show="menuOuvert" x-cloak class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu principal">
            <div class="absolute inset-0 bg-ink-950/30" @click="menuOuvert = false" aria-hidden="true"></div>
            <aside x-show="menuOuvert" x-trap.noscroll="menuOuvert"
                   x-transition:enter="transition-transform duration-200" x-transition:enter-start="-translate-x-full"
                   x-transition:leave="transition-transform duration-150" x-transition:leave-end="-translate-x-full"
                   class="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] bg-surface shadow-flotte">
                <x-layouts::parts.barre-laterale :menu="$menu" :utilisateur="$utilisateur" fermable />
            </aside>
        </div>

        <div class="flex min-h-screen flex-col lg:pl-60" :class="{ 'lg:pl-60': ! menuReduit, 'lg:pl-[4.5rem]': menuReduit, 'transition-[padding] duration-200': menuAnime }">
            {{-- Barre haute : 56 px --}}
            <header class="sticky top-0 z-10 flex h-14 shrink-0 items-center justify-between gap-3 border-b border-line bg-surface px-4 lg:justify-end lg:px-8">
                <button type="button" class="-ml-2 flex h-10 items-center gap-2 rounded-md px-2 text-sm font-medium hover:bg-surface-muted lg:hidden"
                        @click="menuOuvert = true" :aria-expanded="menuOuvert.toString()" aria-label="Ouvrir le menu">
                    <x-ui.icon nom="menu" taille="size-5" />
                    <img src="{{ asset('images/logo-cs2a.png') }}" alt="" class="size-7 rounded-full object-cover">
                    <span>CS2A</span>
                </button>

                <div class="flex items-center gap-3">
                    <span class="text-[13px] text-text-muted">{{ $annee === 'Aucune année' ? 'Aucune année' : 'Année '.$annee }}</span>
                </div>
            </header>

            <main id="contenu" class="flex-1 p-4 sm:p-6 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts::app>
