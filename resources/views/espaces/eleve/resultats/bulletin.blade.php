{{-- Bulletin publié de l'élève. Gabarit : layouts::eleve. --}}
<x-layouts::eleve title="Bulletin">
    <x-ui.entete-page titre="Bulletin" :retour="route('eleve.resultats.index')" retour-libelle="Résultats" />

    @if ($choisi)
        @include('espaces.famille.resultat', ['publie' => $choisi, 'espace' => 'eleve'])
    @else
        <x-ui.etat-vide icone="clock" titre="Aucun bulletin publié" class="mt-6">Il apparaîtra après la publication.</x-ui.etat-vide>
    @endif
</x-layouts::eleve>
