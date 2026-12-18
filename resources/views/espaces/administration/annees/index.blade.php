{{-- Années scolaires (maquette « Années scolaires »). Gabarit : layouts::administration. --}}
<x-layouts::administration title="Années scolaires">
    <x-ui.entete-page titre="Années scolaires">
        <x-slot:actions>
            <x-ui.button variante="secondaire" :href="route('administration.annees.cloture', '2026-2027')">Clôturer l’année</x-ui.button>
            <x-ui.button :href="route('administration.annees.create')"><x-ui.icon nom="plus" />Nouvelle année</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Année</th>
                    <th scope="col" class="px-3 py-3">Période</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($annees as $annee)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $annee['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $annee['periode'] }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$annee['etat']->etat()" :icone="$annee['etat']->icone()">{{ $annee['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <x-ui.button variante="discret" taille="sm">Ouvrir<span class="sr-only"> l’année {{ $annee['nom'] }}</span></x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Une année clôturée est consultable mais n’est plus modifiable. Les résultats, bulletins et décisions sont conservés.</p>
</x-layouts::administration>
