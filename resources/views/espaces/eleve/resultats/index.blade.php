{{-- Résultats par matière d'une période (maquette 17). Gabarit : layouts::eleve. --}}
@php($contexte = \App\Support\DonneesDemoEleve::contexte())

<x-layouts::eleve title="Résultats">
    <x-ui.entete-page titre="Résultats" />

    <div class="mt-6">
        <label for="periode" class="mb-1.5 block text-[13px] font-medium">Période</label>
        <x-ui.select id="periode" taille="lg" :options="['t1' => $resultats['periode']]" valeur="t1" />
    </div>

    <x-ui.card ajuste class="mt-4">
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
                    <span class="text-[13px] text-text-muted">sur {{ $contexte['eleve']['effectif'] }}</span>
                </p>
            </div>
        </div>
    </x-ui.card>

    <x-ui.button :href="route('eleve.resultats.bulletin')" taille="lg" class="mt-4 w-full">Voir le bulletin</x-ui.button>
</x-layouts::eleve>
