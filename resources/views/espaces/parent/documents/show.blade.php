{{-- Documents publiés d'un enfant. Gabarit : layouts::parent. --}}
<x-layouts::parent title="Documents">
    @if ($enfants->count() > 1)
        <x-ui.segments etiquette="Enfants" :elements="$enfants->map(fn ($e) => [
            'libelle' => $e->prenoms,
            'url' => route('parent.documents', $e->id),
            'actif' => $e->id === $enfant->id,
        ])->values()->all()" />
    @endif

    <x-ui.entete-page :titre="$enfant ? 'Documents de '.$enfant->nomComplet() : 'Documents'" class="mt-4" />

    @forelse ($resultats->filter(fn ($r) => $r->bulletin_id || $r->document_id) as $publie)
        <x-ui.card class="mt-4 wrap-anywhere">
            <h2 id="publication-{{ $publie->id }}" class="text-base font-semibold">
                @include('espaces.famille.periode', ['contenu' => $publie->contenu])
            </h2>
            @include('espaces.famille.telechargements', ['publie' => $publie, 'espace' => 'parent'])
        </x-ui.card>
    @empty
        <x-ui.etat-vide icone="file-text" titre="Aucun document" class="mt-4">
            {{ $enfant ? 'Les bulletins apparaissent après la publication des résultats. Vous serez prévenu.' : 'Aucun enfant n’est associé à ce compte. Adressez-vous à l’administration.' }}
            <x-slot:actions>
                @if ($enfant)
                    <x-ui.button :href="route('parent.resultats', $enfant->id)" taille="lg">Voir les résultats</x-ui.button>
                @else
                    <x-ui.button :href="route('parent.enfants')" taille="lg">Voir vos enfants</x-ui.button>
                @endif
            </x-slot:actions>
        </x-ui.etat-vide>
    @endforelse
</x-layouts::parent>
