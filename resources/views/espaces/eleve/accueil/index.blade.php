{{-- Accueil de l'élève : dernier résultat publié. Gabarit : layouts::eleve. --}}
<x-layouts::eleve title="Accueil">
    <x-ui.entete-page :titre="'Bonjour '.($eleve?->prenoms ?? auth()->user()->name)" />

    @if ($publie)
        <x-ui.card class="mt-6">
            <p class="text-[13px] text-text-muted">{{ $publie->contenu['source'] }} · {{ $publie->contenu['classe'] }}</p>
            <p class="mt-3 text-[13px] text-text-muted">Moyenne générale</p>
            <p class="chiffres mt-1 flex items-baseline gap-2">
                <span class="text-chiffre">{{ str_replace('.', ',', $publie->contenu['moyenne'] ?? '—') }}</span>
                <span class="text-base text-text-muted">/ {{ $publie->contenu['base'] }}</span>
            </p>
            <x-ui.button :href="route('eleve.resultats.index')" taille="lg" class="mt-5 w-full">Voir mes résultats</x-ui.button>
        </x-ui.card>
    @else
        <x-ui.etat-vide icone="clock" titre="Aucun résultat publié" class="mt-6">
            {{ $eleve ? 'Vous serez prévenu dès la publication.' : 'Ce compte n’est relié à aucun dossier d’élève. Adressez-vous à l’administration.' }}
        </x-ui.etat-vide>
    @endif
</x-layouts::eleve>
