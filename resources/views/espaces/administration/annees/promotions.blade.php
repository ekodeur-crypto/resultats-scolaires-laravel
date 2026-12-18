{{-- Promotions de fin d'année (maquette « Promotions »). Gabarit : layouts::administration. --}}
<x-layouts::administration title="Promotions">
    <x-ui.entete-page titre="Promotions" sous-titre="Passage vers 2027-2028">
        <x-slot:actions>
            {{-- TODO lot 7 : Action AppliquerPromotions (permission dédiée, transaction, audit) ; la confirmation n'est pas maquettée. --}}
            <x-ui.button>Appliquer les promotions</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.alert etat="info" class="mt-6 flex items-center gap-2">
        <x-ui.icon nom="clock" />
        Les promotions reposent sur les décisions finales validées. Une classe sans décision validée n’est pas incluse.
    </x-ui.alert>

    <x-ui.card ajuste class="mt-4 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-3 py-3">Admis</th>
                    <th scope="col" class="px-3 py-3">Redoublants</th>
                    <th scope="col" class="px-3 py-3">Ajournés</th>
                    <th scope="col" class="px-5 py-3">État</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($classes as $classe)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $classe['classe'] }}</th>
                        <td class="px-3 py-3.5">{{ $classe['eleves'] }}</td>
                        <td class="px-3 py-3.5">{{ $classe['admis'] ?? '—' }}</td>
                        <td class="px-3 py-3.5">{{ $classe['redoublants'] ?? '—' }}</td>
                        <td class="px-3 py-3.5">{{ $classe['ajournes'] ?? '—' }}</td>
                        <td class="px-5 py-3.5">
                            <x-ui.badge :etat="$classe['etat']->etat()" :icone="$classe['etat']->icone()">{{ $classe['etat']->libelle() }}</x-ui.badge>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>
</x-layouts::administration>
