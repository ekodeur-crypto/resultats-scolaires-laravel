{{-- Appréciations (maquette « Appréciations »). Composant : App\Livewire\Enseignant\Appreciations\SaisirAppreciations. --}}
<div>
    <x-ui.entete-page titre="Appréciations" :sous-titre="$entete">
        <x-slot:actions>
            <x-ui.button wire:click="enregistrer">Enregistrer les appréciations</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Élève</th>
                    <th scope="col" class="px-3 py-3">Moyenne</th>
                    <th scope="col" class="w-1/2 px-5 py-3">Appréciation</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eleves as $id => $eleve)
                    <tr wire:key="appreciation-{{ $id }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-2.5 text-left font-semibold">{{ $eleve['nom'] }}</th>
                        <td class="px-3 py-2.5">{{ $eleve['moyenne'] }}</td>
                        <td class="px-5 py-2.5">
                            <label for="appreciation-{{ $id }}" class="sr-only">Appréciation pour {{ $eleve['nom'] }}</label>
                            <x-ui.input id="appreciation-{{ $id }}" placeholder="Ajouter une appréciation" wire:model="appreciations.{{ $id }}"
                                        :invalide="$errors->has('appreciations.'.$id)" class="w-full" />
                            @error('appreciations.'.$id) <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>
</div>
