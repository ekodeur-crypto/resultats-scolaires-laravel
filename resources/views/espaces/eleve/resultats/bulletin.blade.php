{{-- Bulletin publié de l'élève. Gabarit : layouts::eleve. --}}
<x-layouts::eleve title="Bulletin">
    <x-ui.entete-page titre="Bulletin" :sous-titre="$eleve?->nomComplet()"
                      :retour="route('eleve.resultats.index', $choisi ? ['resultat' => $choisi->id] : [])"
                      retour-libelle="Résultats" class="wrap-anywhere [&>a]:min-h-11" />

    @if ($choisi)
        @include('espaces.famille.resultat', ['publie' => $choisi, 'espace' => 'eleve'])
    @else
        <x-ui.etat-vide icone="clock" titre="Aucun bulletin publié" class="mt-6">
            Il apparaîtra après la publication.
            <x-slot:actions>
                <x-ui.button :href="route('eleve.resultats.index')" taille="lg">Voir les résultats</x-ui.button>
            </x-slot:actions>
        </x-ui.etat-vide>
    @endif
</x-layouts::eleve>
