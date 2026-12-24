{{--
    Gabarit DOCUMENTATION — commun à tous les espaces : barre haute avec la recherche, menu des guides, puis le texte.
    Sous 1024 px, le menu se replie au-dessus du texte.

    @param  string       $title      titre de l'onglet
    @param  array        $menu       groupe => [page => titre] (App\Support\Documentation::menu)
    @param  string|null  $page       page ouverte
    @param  array        $sommaire   parties de la page ouverte : ancre => titre
    @param  string       $recherche  texte cherché
--}}
@props(['title', 'menu', 'page' => null, 'sommaire' => [], 'recherche' => ''])

<x-layouts::app :title="$title">
    <header class="sticky top-0 z-10 border-b border-line bg-surface">
        <div class="mx-auto flex min-h-14 max-w-6xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-2 lg:px-8">
            <a href="{{ route('documentation.index') }}" class="flex min-h-10 items-center gap-2.5 text-text hover:text-text">
                <img src="{{ asset('images/logo-cs2a.png') }}" alt="" class="size-8 rounded-full object-cover">
                <span class="text-[15px] font-semibold">Documentation</span>
            </a>
            <a href="{{ route('espaces') }}" class="ml-auto flex min-h-11 items-center gap-1.5 text-[13px] font-medium text-text-muted hover:text-text sm:order-last sm:ml-0">
                <x-ui.icon nom="chevron-left" />Retour à la plateforme
            </a>
            <form method="GET" action="{{ route('documentation.index') }}" role="search" class="w-full sm:ml-auto sm:w-72">
                <x-ui.recherche id="recherche-documentation" name="q" libelle="Rechercher dans les guides" :value="$recherche" />
            </form>
        </div>
    </header>

    <div class="mx-auto max-w-6xl px-4 py-6 lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-10 lg:px-8 lg:py-8">
        <aside class="hidden lg:block">
            <div class="sticky top-22 max-h-[calc(100vh-7rem)] overflow-y-auto pb-4">
                <x-layouts::parts.menu-documentation :menu="$menu" :page="$page" :sommaire="$sommaire" />
            </div>
        </aside>

        <details class="mb-6 rounded-lg border border-line bg-surface lg:hidden">
            <summary class="flex min-h-11 cursor-pointer items-center gap-2 px-4 text-sm font-medium"><x-ui.icon nom="menu" />Tous les guides</summary>
            <div class="px-2 pb-3">
                <x-layouts::parts.menu-documentation :menu="$menu" :page="$page" :sommaire="$sommaire" />
            </div>
        </details>

        <main id="contenu" class="min-w-0 max-w-3xl">
            {{ $slot }}
        </main>
    </div>
</x-layouts::app>
