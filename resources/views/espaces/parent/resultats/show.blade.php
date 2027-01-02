{{-- Résultats publiés d'un enfant. Gabarit : layouts::parent. --}}
<x-layouts::parent title="Résultats">
    @if ($enfants->count() > 1)
        <x-ui.segments etiquette="Enfants" :elements="$enfants->map(fn ($e) => [
            'libelle' => $e->prenoms,
            'url' => route('parent.resultats', $e->id),
            'actif' => $e->id === $enfant->id,
        ])->values()->all()" />
    @endif

    <x-ui.entete-page :titre="$enfant ? 'Résultats de '.$enfant->nomComplet() : 'Résultats'" class="mt-4" />

    @if ($choisi)
        @include('espaces.famille.resultat', ['publie' => $choisi, 'espace' => 'parent', 'publications' => $resultats])
    @else
        <x-ui.etat-vide icone="clock" titre="Aucun résultat publié" class="mt-4">
            {{ $enfant ? 'Vous serez prévenu dès la publication.' : 'Aucun enfant n’est associé à ce compte. Adressez-vous à l’administration.' }}
            <x-slot:actions>
                @if ($enfant)
                    <x-ui.button :href="route('parent.notifications')" taille="lg">Voir les notifications</x-ui.button>
                @else
                    <x-ui.button :href="route('parent.enfants')" taille="lg">Voir vos enfants</x-ui.button>
                @endif
            </x-slot:actions>
        </x-ui.etat-vide>
    @endif
</x-layouts::parent>
