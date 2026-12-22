{{-- Rattrapages d'un examen (maquette « Rattrapage »). Gabarit : layouts::administration. --}}
<x-layouts::administration title="Rattrapages">
    <x-ui.entete-page titre="Rattrapages" :sous-titre="$examen" :retour="route('administration.notes.index')" retour-libelle="Notes">
        <x-slot:actions>
            {{-- TODO lot 4 : formulaire de planification (non maquetté). --}}
            @can('examens.creer_rattrapage')
                <x-ui.button bientot>Planifier un rattrapage</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Élève</th>
                <th scope="col" class="px-3 py-3">Matière</th>
                <th scope="col" class="px-3 py-3">Motif</th>
                <th scope="col" class="px-3 py-3">Note de rattrapage</th>
                <th scope="col" class="px-5 py-3">État</th>
            </x-slot:entete>

            @foreach ($rattrapages as $rattrapage)
                <tr class="border-t border-line">
                    <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $rattrapage['eleve'] }}</th>
                    <td class="px-3 py-3.5">{{ $rattrapage['matiere'] }}</td>
                    <td class="px-3 py-3.5">{{ $rattrapage['motif'] }}</td>
                    <td class="px-3 py-3.5">{{ $rattrapage['note'] ?? '—' }}</td>
                    <td class="px-5 py-3.5">
                        <x-ui.badge :etat="$rattrapage['etat']->etat()" :icone="$rattrapage['etat']->icone()">{{ $rattrapage['etat']->libelle() }}</x-ui.badge>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Règle appliquée : {{ $regle }}. Une note manquante n’est jamais comptée comme zéro.</p>
</x-layouts::administration>
