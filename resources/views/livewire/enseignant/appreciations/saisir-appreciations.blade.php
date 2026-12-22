{{-- Appréciations (maquette « Appréciations »). Composant : App\Livewire\Enseignant\Appreciations\SaisirAppreciations. --}}
<div>
    <x-ui.entete-page titre="Appréciations" :sous-titre="$entete">
        <x-slot:actions>
            <x-ui.button wire:click="enregistrer">Enregistrer les appréciations</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    {{-- Sous 640 px, chaque ligne passe sur deux niveaux : nom et moyenne, puis le champ sur toute la largeur --}}
    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete class="max-sm:hidden">
                <th scope="col" class="px-5 py-3">Élève</th>
                <th scope="col" class="px-3 py-3">Moyenne</th>
                <th scope="col" class="w-1/2 px-5 py-3">Appréciation</th>
            </x-slot:entete>

            @foreach ($eleves as $id => $eleve)
                <tr wire:key="appreciation-{{ $id }}" class="border-t border-line max-sm:flex max-sm:flex-wrap max-sm:items-baseline max-sm:justify-between max-sm:py-2 max-sm:first:border-t-0">
                    <th scope="row" class="px-5 py-2.5 text-left font-semibold">{{ $eleve['nom'] }}</th>
                    <td class="px-3 py-2.5 max-sm:px-5"><span class="text-text-muted sm:hidden">Moyenne </span>{{ $eleve['moyenne'] }}</td>
                    <td class="px-5 py-2.5 max-sm:w-full">
                        <label for="appreciation-{{ $id }}" class="sr-only">Appréciation pour {{ $eleve['nom'] }}</label>
                        <x-ui.input id="appreciation-{{ $id }}" placeholder="Ajouter une appréciation" wire:model="appreciations.{{ $id }}" class="w-full" />
                        <x-ui.erreur pour="appreciation-{{ $id }}" cle="appreciations.{{ $id }}" />
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
</div>
