{{-- « Vos enfants » : choix de l'enfant à consulter (maquette 20). Page sans barre d'onglets : on choisit d'abord un enfant. --}}
<x-layouts::app title="Vos enfants">
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex h-14 w-full max-w-xl items-center justify-between gap-3 px-4">
            <img src="{{ asset('images/logo-cs2a.png') }}" alt="Logo CS2A" class="size-8 rounded-full object-cover">
            <div class="flex items-center gap-2">
                @if (count(\App\Support\Autorisation\Espaces::pour(auth()->user())) > 1)
                    <a href="{{ route('espaces') }}" class="inline-flex min-h-11 items-center text-[13px] font-medium text-text-muted hover:text-text">Changer d’espace</a>
                @endif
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

                        <span class="min-w-0 flex-1 wrap-anywhere">
                            <span class="block text-sm font-semibold">{{ $enfant->nomComplet() }}</span>
                            <span class="block text-[13px] text-text-muted">{{ $enfant->inscriptions->first()?->classeAnnuelle?->libelle ?? 'Sans classe' }}</span>
                        </span>
                        <x-ui.icon nom="chevron-right" class="text-text-subtle" />
                    </a>
                </li>
            @empty
                <li>
                    <x-ui.etat-vide icone="users" titre="Aucun enfant associé">
                        L’école doit relier ce compte à votre enfant. Adressez-vous à l’administration : sans ce lien, aucun résultat ne s’affiche.
                        <x-slot:actions>
                            <x-ui.button :href="route('parent.notifications')" taille="lg">Voir les notifications</x-ui.button>
                        </x-slot:actions>
                    </x-ui.etat-vide>
                </li>
            @endforelse
        </ul>
    </main>
</x-layouts::app>
