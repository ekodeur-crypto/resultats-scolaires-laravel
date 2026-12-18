{{-- Accueil de l'élève : dernier résultat publié (maquette 16). Gabarit : layouts::eleve. --}}
@php($contexte = \App\Support\DonneesDemoEleve::contexte())

<x-layouts::eleve title="Accueil">
    <x-ui.entete-page :titre="'Bonjour '.$contexte['eleve']['prenom']" :sous-titre="$contexte['eleve']['classe'].' · Année '.$contexte['annee']" />

    <x-ui.card class="mt-6">
        <p class="text-[13px] text-text-muted">{{ $resultats['periode'] }}</p>
        <p class="mt-3 text-[13px] text-text-muted">Moyenne générale</p>
        <p class="chiffres mt-1 flex items-baseline gap-2">
            <span class="text-chiffre">{{ $resultats['moyenne'] }}</span>
            <span class="text-base text-text-muted">/ {{ $resultats['bareme'] }}</span>
        </p>
        <p class="mt-1 text-[13px] text-text-muted">Rang {{ $resultats['rang'] }} sur {{ $contexte['eleve']['effectif'] }}</p>

        <x-ui.button :href="route('eleve.resultats.index')" taille="lg" class="mt-5 w-full">Voir mes résultats</x-ui.button>

        <p class="mt-4 text-xs text-text-muted">Publié le {{ $resultats['publie_le'] }}</p>
    </x-ui.card>

    <a href="{{ route('eleve.resultats.bulletin') }}"
       class="mt-4 flex min-h-16 items-center justify-between gap-4 rounded-lg border border-line bg-surface px-5 text-text hover:bg-surface-muted hover:text-text">
        <span class="flex items-center gap-3">
            <x-ui.icon nom="file" taille="size-5" class="text-brand-600" />
            <span>
                <span class="block text-sm font-medium">Bulletin du Trimestre 1</span>
                <span class="block text-xs text-text-muted">PDF</span>
            </span>
        </span>
        <x-ui.icon nom="chevron-right" class="text-text-subtle" />
    </a>
</x-layouts::eleve>
