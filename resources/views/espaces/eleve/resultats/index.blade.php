{{-- Résultats publiés de l'élève. Gabarit : layouts::eleve. --}}
<x-layouts::eleve title="Résultats">
    <x-ui.entete-page titre="Résultats" :sous-titre="$eleve?->nomComplet()" class="wrap-anywhere" />

    @if ($choisi)
        @include('espaces.famille.resultat', ['publie' => $choisi, 'espace' => 'eleve', 'publications' => $resultats])
    @else
        <x-ui.etat-vide icone="clock" titre="Aucun résultat publié" class="mt-6">
            {{ $eleve ? 'Vous serez prévenu dès la publication.' : 'Ce compte n’est relié à aucun dossier d’élève. Adressez-vous à l’administration.' }}
            @if ($eleve)
                <x-slot:actions>
                    <x-ui.button :href="route('eleve.notifications.index')" taille="lg">Voir les notifications</x-ui.button>
                </x-slot:actions>
            @endif
        </x-ui.etat-vide>
    @endif
</x-layouts::eleve>
