{{--
    En-tête de page — le haut de chaque écran d'espace, identique partout (maquettes 7 à 15) :

        ‹ Lien de retour (facultatif)
        Titre de la page                                    [actions à droite]
        Sous-titre (examen, contexte…)

    Usage :
        <x-ui.entete-page titre="Notes" sous-titre="Suivez la saisie…" :retour="route(…)" retour-libelle="Mes classes">
            <x-slot:actions> <x-ui.button>…</x-ui.button> </x-slot:actions>
        </x-ui.entete-page>

    `sous-titre` accepte du texte simple, ou un slot <x-slot:sous-titre> pour y mettre un badge.
--}}
@props(['titre', 'sousTitre' => null, 'retour' => null, 'retourLibelle' => 'Retour'])

<div {{ $attributes->class('flex flex-col gap-2') }}>
    @if ($retour)
        <a href="{{ $retour }}" class="-ml-2 inline-flex min-h-10 items-center gap-1.5 self-start px-2 text-[13px] font-medium text-text-muted hover:text-text">
            <x-ui.icon nom="chevron-left" />{{ $retourLibelle }}
        </a>
    @endif

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex min-w-0 flex-col gap-1">
            <h1 class="wrap-anywhere text-2xl font-semibold tracking-tight">{{ $titre }}</h1>
            @if ($sousTitre)
                <div class="flex flex-wrap items-center gap-2 text-sm text-text-muted">{{ $sousTitre }}</div>
            @endif
        </div>

        @isset($actions)
            <div class="flex min-w-0 flex-wrap items-center gap-3">{{ $actions }}</div>
        @endisset
    </div>
</div>
