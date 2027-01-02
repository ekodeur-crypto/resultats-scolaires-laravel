{{-- Appréciations. Composant : App\Livewire\Enseignant\Appreciations\SaisirAppreciations. --}}
<div>
    <x-ui.entete-page titre="Appréciations" sous-titre="Un texte par élève, pour le trimestre et la matière choisis.">
        <x-slot:actions>
            @if ($eleves !== [])
                <x-ui.button wire:click="enregistrer">Enregistrer les appréciations</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @if ($annee === null)
        <x-ui.etat-vide icone="calendar" titre="Aucune année scolaire" class="mt-6">
            Les appréciations se saisissent dans une année ouverte. Demandez à l’administration de la créer.
            <x-slot:actions>
                <x-ui.button :href="route('enseignant.classes.index')">Voir mes classes</x-ui.button>
            </x-slot:actions>
        </x-ui.etat-vide>
    @elseif ($affectations === [])
        <x-ui.etat-vide icone="school" titre="Aucune classe affectée" class="mt-6">
            Vous pourrez écrire les appréciations dès qu’une classe et une matière vous seront affectées. Prévenez l’administration si une classe manque.
            <x-slot:actions>
                <x-ui.button :href="route('enseignant.classes.index')">Voir mes classes</x-ui.button>
            </x-slot:actions>
        </x-ui.etat-vide>
    @elseif ($periodes === [])
        <x-ui.etat-vide icone="clock" titre="Aucun trimestre commencé" class="mt-6">
            Les appréciations s’écrivent une fois le trimestre commencé.
            <x-slot:actions>
                <x-ui.button :href="route('enseignant.classes.index')">Voir mes classes</x-ui.button>
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
        <div class="mt-4 flex flex-wrap gap-3">
            <div class="w-full sm:w-72">
                <label for="affectation" class="text-[13px] font-medium text-text-muted">Classe et matière</label>
                <x-ui.select id="affectation" :options="$affectations" wire:model.live="affectation" />
            </div>
            <div class="w-full sm:w-56">
                <label for="periode" class="text-[13px] font-medium text-text-muted">Trimestre</label>
                <x-ui.select id="periode" :options="$periodes" wire:model.live="periode" />
            </div>
        </div>

        @if ($eleves === [])
            <x-ui.etat-vide icone="users" titre="Aucun élève inscrit" class="mt-6">
                Les élèves apparaissent quand leur inscription est validée.
            </x-ui.etat-vide>
        @else
            <x-ui.card ajuste class="mt-6 overflow-x-auto">
                <x-ui.table>
                    <x-slot:entete class="max-sm:hidden">
                        <th scope="col" class="px-5 py-3">Élève</th>
                        <th scope="col" class="w-1/2 px-5 py-3">Appréciation</th>
                    </x-slot:entete>
                    @foreach ($eleves as $id => $eleve)
                        <tr wire:key="appreciation-{{ $id }}" class="border-t border-line max-sm:flex max-sm:flex-wrap max-sm:items-baseline max-sm:justify-between max-sm:py-2 max-sm:first:border-t-0">
                            <th scope="row" class="px-5 py-2.5 text-left font-semibold">{{ $eleve['nom'] }}</th>
                            <td class="px-5 py-2.5 max-sm:w-full">
                                <label for="appreciation-{{ $id }}" class="sr-only">Appréciation pour {{ $eleve['nom'] }}</label>
                                <x-ui.input id="appreciation-{{ $id }}" placeholder="Ajouter une appréciation" wire:model="appreciations.{{ $id }}" class="w-full" />
                                <x-ui.erreur pour="appreciation-{{ $id }}" cle="appreciations.{{ $id }}" />
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        @endif
    @endif
</div>
