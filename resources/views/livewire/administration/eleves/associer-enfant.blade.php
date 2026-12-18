{{-- Association parent-élève (maquette « Association parent-élève »). Composant : App\Livewire\Administration\Eleves\AssocierEnfants. --}}
<div>
    <x-ui.entete-page :titre="$fiche['nom']" sous-titre="Associer des enfants" :retour="route('administration.eleves.index', ['onglet' => 'parents'])" retour-libelle="Parents" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Enfants associés">
            @if ($lignes)
                <div class="overflow-x-auto rounded-md border border-line">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[13px] font-medium text-text-muted">
                                <th scope="col" class="px-4 py-2.5">Élève</th>
                                <th scope="col" class="px-3 py-2.5">Classe</th>
                                <th scope="col" class="px-3 py-2.5">Lien</th>
                                <th scope="col" class="px-4 py-2.5"><span class="sr-only">Action</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lignes as $ligne)
                                <tr wire:key="associe-{{ $ligne['eleve'] }}" class="border-t border-line">
                                    <th scope="row" class="px-4 py-3 text-left font-semibold">{{ $ligne['nom'] }}</th>
                                    <td class="px-3 py-3">{{ $ligne['classe'] }}</td>
                                    <td class="px-3 py-3">{{ $ligne['lien'] }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <x-ui.button variante="discret" taille="sm" wire:click="retirer('{{ $ligne['eleve'] }}')">Retirer<span class="sr-only"> {{ $ligne['nom'] }}</span></x-ui.button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-text-muted">Aucun enfant associé pour le moment.</p>
            @endif
        </x-ui.card>

        <x-ui.card titre="Ajouter un enfant">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="recherche-eleve" class="mb-1.5 block text-[13px] font-medium">Rechercher un élève</label>
                    <x-ui.input id="recherche-eleve" placeholder="Nom ou matricule" wire:model="recherche" :invalide="$errors->has('recherche')" class="w-full" />
                    @error('recherche') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="lien" class="mb-1.5 block text-[13px] font-medium">Lien</label>
                    <x-ui.select id="lien" :options="$liens" wire:model="lien" />
                </div>
            </div>
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.eleves.index', ['onglet' => 'parents'])">Annuler</x-ui.button>
        <x-ui.button wire:click="enregistrer">Enregistrer</x-ui.button>
    </div>
</div>
