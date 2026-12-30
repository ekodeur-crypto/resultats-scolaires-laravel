{{-- Documents publiés d'un enfant. Gabarit : layouts::parent. --}}
<x-layouts::parent title="Documents">
    @if ($enfants->count() > 1)
        <x-ui.segments etiquette="Enfants" :elements="$enfants->map(fn ($e) => [
            'libelle' => $e->prenoms,
            'url' => route('parent.documents', $e->id),
            'actif' => $e->id === $enfant->id,
        ])->values()->all()" />
    @endif

    <x-ui.entete-page titre="Documents" class="mt-4" />

    @forelse ($resultats->filter(fn ($r) => $r->bulletin_id || $r->document_id) as $publie)
        <x-ui.card :titre="$publie->contenu['source']" class="mt-4">
            @include('espaces.famille.telechargements', ['publie' => $publie, 'espace' => 'parent'])
        </x-ui.card>
    @empty
        <x-ui.card class="mt-4">
            <p class="text-[13px] text-text-muted">Aucun document pour le moment. Ils apparaissent après la publication des résultats.</p>
        </x-ui.card>
    @endforelse
</x-layouts::parent>
