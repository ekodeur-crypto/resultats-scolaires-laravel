{{-- Résultats publiés d'un enfant (maquettes 21 et 22). Gabarit : layouts::parent. --}}
<x-layouts::parent title="Résultats de {{ $enfant['prenom'] }}">
    <h1 class="sr-only">Résultats de {{ $enfant['prenom'] }} {{ $enfant['nom'] }}</h1>

    <x-ui.segments etiquette="Enfants" :elements="collect($enfants)->map(fn ($e) => [
        'libelle' => $e['prenom'],
        'url' => route('parent.resultats', $e['slug']),
        'actif' => $e['slug'] === $enfant['slug'],
    ])->values()->all()" />

    @if ($resultats)
        <p class="mt-4 text-[13px] text-text-muted">{{ $enfant['classe'] }} · {{ $periode }}</p>

        <x-ui.card ajuste class="mt-3">
            <ul>
                @foreach ($resultats['matieres'] as $matiere)
                    <li @class(['flex min-h-14 items-center justify-between gap-4 px-5 py-2', 'border-t border-line' => ! $loop->first])>
                        <span>
                            <span class="block text-sm font-medium">{{ $matiere['nom'] }}</span>
                            <span class="block text-xs text-text-muted">coef. {{ $matiere['coef'] }}</span>
                        </span>
                        @isset($matiere['note'])
                            <span class="chiffres text-base font-semibold">{{ $matiere['note'] }}</span>
                        @else
                            <x-ui.badge>{{ $matiere['statut'] }}</x-ui.badge>
                        @endisset
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        <x-ui.card class="mt-4">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-[13px] text-text-muted">Moyenne générale</p>
                    <p class="chiffres mt-1 flex items-baseline gap-1.5">
                        <span class="text-2xl font-semibold">{{ $resultats['moyenne'] }}</span>
                        <span class="text-[13px] text-text-muted">/ {{ $resultats['bareme'] }}</span>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-[13px] text-text-muted">Rang</p>
                    <p class="chiffres mt-1 flex items-baseline justify-end gap-1.5">
                        <span class="text-2xl font-semibold">{{ $resultats['rang'] }}</span>
                        <span class="text-[13px] text-text-muted">sur 38</span>
                    </p>
                </div>
            </div>
        </x-ui.card>

        <x-ui.button :href="route('parent.documents', $enfant['slug'])" taille="lg" class="mt-4 w-full">Voir les documents</x-ui.button>
    @else
        <x-ui.etat-vide icone="clock" titre="Résultats non publiés" class="mt-4">
            Les résultats du Trimestre 1 de la {{ $enfant['classe'] }} ne sont pas encore publiés. Vous serez prévenu dès leur publication.
        </x-ui.etat-vide>
    @endif
</x-layouts::parent>
