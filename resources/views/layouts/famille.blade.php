{{--
    COQUILLE FAMILLE — la mise en page des espaces ÉLÈVE et PARENT (maquettes 16 à 19 du canevas),
    pensée pour le téléphone d'abord :

        ┌──────────────────────────────────────┐
        │ logo CS2A              Démo   (avatar)│  ← barre haute (56 px)
        ├──────────────────────────────────────┤
        │ <main id="contenu"> : colonne de      │
        │   36 rem au plus, centrée             │
        │   x-ui.entete-page, puis les cartes   │
        ├──────────────────────────────────────┤
        │ Accueil  Résultats  Historique  Notif.│  ← barre d'onglets fixe (64 px)
        └──────────────────────────────────────┘

    Pas de barre latérale : le menu est la barre d'onglets du bas (App\Support\Navigation).
    L'avatar ramène au choix de l'espace (« Changer d'espace »).

    Ne s'utilise pas directement dans une page : passer par x-layouts::eleve (ou le futur
    x-layouts::parent), qui fournit le menu et l'utilisateur.

    @param  string|null  $title        titre de l'onglet
    @param  array        $menu         groupes de liens (App\Support\Navigation) ; les liens sont à plat dans la barre
    @param  array        $utilisateur  ['nom', 'initiales', 'role']
--}}
@props(['title' => null, 'menu' => [], 'utilisateur'])

<x-layouts::app :title="$title">
    <header class="sticky top-0 z-10 border-b border-line bg-surface">
        <div class="mx-auto flex h-14 w-full max-w-xl items-center justify-between gap-3 px-4">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-cs2a.png') }}" alt="Logo CS2A" class="size-8 rounded-full object-cover">
                <span class="text-[15px] font-semibold">CS2A</span>
            </div>

            <div class="flex items-center gap-1">
                <x-ui.badge class="border border-line bg-surface">Démo</x-ui.badge>
                <a href="{{ route('documentation.index') }}" class="flex size-11 items-center justify-center rounded-full text-text-muted hover:text-text" aria-label="Documentation">
                    <x-ui.icon nom="book-open" />
                </a>
                <a href="{{ route('espaces') }}" class="flex size-11 items-center justify-center rounded-full"
                   aria-label="{{ count(\App\Support\Autorisation\Espaces::pour(auth()->user())) > 1 ? 'Changer d’espace' : 'Accueil' }} ({{ $utilisateur['nom'] }}, {{ $utilisateur['role'] }})">
                    <span class="flex size-8 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white" aria-hidden="true">{{ $utilisateur['initiales'] }}</span>
                </a>
                <x-layouts::parts.deconnexion icone />
            </div>
        </div>
    </header>

    <main id="contenu" class="mx-auto w-full max-w-xl px-4 pb-28 pt-6">
        {{ $slot }}
    </main>

    <nav aria-label="Navigation principale" class="fixed inset-x-0 bottom-0 z-10 border-t border-line bg-surface">
        <ul class="mx-auto flex max-w-xl">
            @foreach ($menu as $groupe)
                @foreach ($groupe['liens'] as $lien)
                    <li class="flex-1"><x-layouts::parts.onglet-famille :lien="$lien" /></li>
                @endforeach
            @endforeach
        </ul>
    </nav>
</x-layouts::app>
