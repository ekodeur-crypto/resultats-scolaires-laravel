{{-- Résultats publiés de l'élève. Gabarit : layouts::eleve. --}}
<x-layouts::eleve title="Résultats">
    <x-ui.entete-page titre="Résultats" />

    @if ($choisi)
        @if ($resultats->count() > 1)
            <nav aria-label="Publications" class="mt-4 flex flex-wrap gap-2">
                @foreach ($resultats as $publie)
                    <x-ui.button :href="route('eleve.resultats.index', ['resultat' => $publie->id])" :variante="$publie->id === $choisi->id ? 'primaire' : 'secondaire'" taille="sm">{{ $publie->contenu['source'] }}</x-ui.button>
                @endforeach
            </nav>
        @endif

        @include('espaces.famille.resultat', ['publie' => $choisi, 'espace' => 'eleve'])
    @else
        <x-ui.etat-vide icone="clock" titre="Aucun résultat publié" class="mt-6">Vous serez prévenu dès la publication.</x-ui.etat-vide>
    @endif
</x-layouts::eleve>
