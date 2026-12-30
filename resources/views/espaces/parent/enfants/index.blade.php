{{-- « Vos enfants » : choix de l'enfant à consulter (maquette 20). Page sans barre d'onglets : on choisit d'abord un enfant. --}}
<x-layouts::app title="Vos enfants">
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex h-14 w-full max-w-xl items-center justify-between gap-3 px-4">
            <img src="{{ asset('images/logo-cs2a.png') }}" alt="Logo CS2A" class="size-8 rounded-full object-cover">
            <div class="flex items-center gap-2">
                @if (count(\App\Support\Autorisation\Espaces::pour(auth()->user())) > 1)
                    <a href="{{ route('espaces') }}" class="inline-flex min-h-11 items-center text-[13px] font-medium text-text-muted hover:text-text">Changer d’espace</a>
                @endif
                <a href="{{ route('documentation.index') }}" class="flex min-h-11 items-center gap-2 text-[13px] text-text-muted hover:text-text"><x-ui.icon nom="book-open" />Documentation</a>
                <x-layouts::parts.deconnexion />
            </div>
        </div>
    </header>

    <main id="contenu" class="mx-auto w-full max-w-xl px-4 pb-10 pt-6">
        <x-ui.entete-page titre="Vos enfants" sous-titre="Choisissez un enfant." />

        <ul class="mt-6 space-y-3">
            @forelse ($enfants as $enfant)
                <li>
                    <a href="{{ route('parent.resultats', $enfant->id) }}"
                       class="flex min-h-20 items-center gap-4 rounded-lg border border-line bg-surface p-4 text-text hover:bg-surface-muted hover:text-text">

                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold">{{ $enfant->nomComplet() }}</span>
                            <span class="block text-[13px] text-text-muted">{{ $enfant->inscriptions->first()?->classeAnnuelle?->libelle ?? 'Sans classe' }}</span>
                        </span>
                        <x-ui.icon nom="chevron-right" class="text-text-subtle" />
                    </a>
                </li>
            @empty
                <li class="text-[13px] text-text-muted">Aucun enfant n’est associé à ce compte. Adressez-vous à l’administration.</li>
            @endforelse
        </ul>
    </main>
</x-layouts::app>
