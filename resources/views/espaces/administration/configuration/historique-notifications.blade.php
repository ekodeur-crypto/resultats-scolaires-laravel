{{-- Historique des envois de notifications (maquette « Historique des notifications »). Gabarit : layouts::administration. --}}
<x-layouts::administration title="Historique des envois">
    <x-ui.entete-page titre="Historique des envois" :retour="route('administration.configuration.index', ['onglet' => 'notifications'])" retour-libelle="Notifications" />

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Date</th>
                <th scope="col" class="px-3 py-3">Déclencheur</th>
                <th scope="col" class="px-3 py-3">Destinataires</th>
                <th scope="col" class="px-5 py-3">État</th>
            </x-slot:entete>

            @foreach ($envois as $envoi)
                <tr class="border-t border-line">
                    <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $envoi['date'] }}</th>
                    <td class="px-3 py-3.5">{{ $envoi['declencheur'] }}</td>
                    <td class="px-3 py-3.5">{{ $envoi['destinataires'] }}</td>
                    <td class="px-5 py-3.5">
                        <x-ui.badge :etat="$envoi['etat']->etat()" :icone="$envoi['etat']->icone()">{{ $envoi['etat']->libelle() }}</x-ui.badge>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
</x-layouts::administration>
