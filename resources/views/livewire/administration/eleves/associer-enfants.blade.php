{{-- Association parent-élève (maquette « Association parent-élève »). Composant : App\Livewire\Administration\Eleves\AssocierEnfants. --}}
<div>
    <x-ui.entete-page :titre="$fiche->nomComplet()" sous-titre="Associer des enfants" :retour="route('administration.eleves.index', ['onglet' => 'parents'])" retour-libelle="Parents" />

    <x-ui.statut />

    @error('general')
        <x-ui.alert etat="danger" class="mt-4">{{ implode(' ', $errors->get('general')) }}</x-ui.alert>
    @enderror
    <div class="mt-6 space-y-6">
        <x-ui.card titre="Enfants associés">
            @if ($associations->isNotEmpty())
                <div class="overflow-x-auto rounded-md border border-line">
                    <x-ui.table>
                        <x-slot:entete>
                            <th scope="col" class="px-4 py-2.5">Élève</th>
                            <th scope="col" class="px-3 py-2.5">Matricule</th>
                            <th scope="col" class="px-3 py-2.5">Lien</th>
                            <th scope="col" class="px-4 py-2.5"><span class="sr-only">Action</span></th>
                        </x-slot:entete>

                        @foreach ($associations as $association)
                            <tr wire:key="associe-{{ $association->id }}" class="border-t border-line">
                                <th scope="row" class="px-4 py-3 text-left font-semibold">{{ $association->eleve->nomComplet() }}</th>
                                <td class="px-3 py-3">{{ $association->eleve->matricule }}</td>
                                <td class="px-3 py-3">{{ $association->lien->libelle() }}</td>
                                <td class="px-4 py-3 text-right">
                                    @can('parents.dissocier')
                                        <x-ui.button variante="discret" taille="sm" wire:click="retirer('{{ $association->id }}')">Retirer<span class="sr-only"> {{ $association->eleve->nomComplet() }}</span></x-ui.button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                </div>
                <x-ui.field pour="motif" libelle="Motif (pour retirer)" class="mt-3">
                    <x-ui.input id="motif" wire:model="motif" class="w-full" />
                </x-ui.field>
            @else
                <p class="text-sm text-text-muted">Aucun enfant associé pour le moment.</p>
            @endif
        </x-ui.card>

        <x-ui.card titre="Ajouter un enfant">
            <div class="grid gap-4 sm:grid-cols-2">
                @if ($choisi)
                    <div>
                        <p class="mb-1.5 text-[13px] font-medium">Élève choisi</p>
                        <div class="flex min-h-10 items-center justify-between gap-3 rounded-md border border-line bg-surface-muted px-3" role="status">
                            <span class="text-sm"><span class="font-semibold">{{ $choisi->nomComplet() }}</span> · {{ $choisi->matricule }}</span>
                            <x-ui.button variante="discret" taille="sm" wire:click="changerEleve">Changer<span class="sr-only"> d’élève</span></x-ui.button>
                        </div>
                    </div>
                @else
                    <x-ui.field pour="recherche-eleve" libelle="Rechercher un élève" cle="recherche" aide="Tapez un nom ou un matricule, puis choisissez l’élève dans la liste.">
                        <x-ui.input id="recherche-eleve" type="search" placeholder="Nom ou matricule" autocomplete="off" aria-describedby="recherche-eleve-aide"
                                    wire:model.live.debounce.300ms="recherche" class="w-full" />
                    </x-ui.field>
                @endif
                <x-ui.field pour="lien" libelle="Lien">
                    <x-ui.select id="lien" :options="$liens" wire:model="lien" />
                </x-ui.field>
            </div>

            {{-- Le nom seul ne suffit pas (homonymes, frères et sœurs) : on choisit toujours une personne précise --}}
            @if (! $choisi && trim($recherche) !== '')
                <p class="mt-4 text-[13px] text-text-muted" role="status">
                    {{ count($resultats) === 0 ? 'Aucun élève à associer ne correspond.' : count($resultats).(count($resultats) > 1 ? ' élèves trouvés' : ' élève trouvé') }}
                </p>
                @if ($resultats->isNotEmpty())
                    <ul class="mt-2 max-h-72 overflow-y-auto rounded-md border border-line">
                        @foreach ($resultats as $eleve)
                            <li wire:key="resultat-{{ $eleve->id }}" @class(['border-t border-line' => ! $loop->first])>
                                <button type="button" wire:click="choisir('{{ $eleve->id }}')" class="flex min-h-11 w-full items-center justify-between gap-3 px-4 py-2 text-left text-sm hover:bg-surface-muted">
                                    <span class="font-semibold">{{ $eleve->nomComplet() }}</span>
                                    <span class="text-text-muted">{{ $eleve->matricule }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.eleves.index', ['onglet' => 'parents'])">Annuler</x-ui.button>
        <x-ui.button wire:click="enregistrer">Enregistrer</x-ui.button>
    </div>
</div>
