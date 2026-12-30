{{-- Résultats publiés d'un enfant. Gabarit : layouts::parent. --}}
<x-layouts::parent title="Résultats">
    @if ($enfants->count() > 1)
        <x-ui.segments etiquette="Enfants" :elements="$enfants->map(fn ($e) => [
            'libelle' => $e->prenoms,
            'url' => route('parent.resultats', $e->id),
            'actif' => $e->id === $enfant->id,
        ])->values()->all()" />
    @endif

    <x-ui.entete-page :titre="$enfant ? 'Résultats de '.$enfant->prenoms : 'Résultats'" class="mt-4" />

    @if ($choisi)
        @if ($resultats->count() > 1)
            <nav aria-label="Publications" class="mt-4 flex flex-wrap gap-2">
                @foreach ($resultats as $publie)
                    <x-ui.button :href="route('parent.resultats', ['enfant' => $enfant->id, 'resultat' => $publie->id])" :variante="$publie->id === $choisi->id ? 'primaire' : 'secondaire'" taille="sm">{{ $publie->contenu['source'] }}</x-ui.button>
                @endforeach
            </nav>
        @endif

        @include('espaces.famille.resultat', ['publie' => $choisi, 'espace' => 'parent'])
    @else
        <x-ui.etat-vide icone="clock" titre="Aucun résultat publié" class="mt-4">
            {{ $enfant ? 'Vous serez prévenu dès la publication.' : 'Aucun enfant n’est associé à ce compte.' }}
        </x-ui.etat-vide>
    @endif
</x-layouts::parent>
