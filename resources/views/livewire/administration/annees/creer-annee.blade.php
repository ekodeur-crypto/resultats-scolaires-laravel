{{-- Nouvelle année scolaire (maquette « Nouvelle année »). Composant : App\Livewire\Administration\Annees\CreerAnnee. --}}
<div>
    <x-ui.entete-page titre="Nouvelle année scolaire" :retour="route('administration.annees.index')" retour-libelle="Années scolaires" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Période">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="nom" class="mb-1.5 block text-[13px] font-medium">Nom</label>
                    <x-ui.input id="nom" wire:model="nom" :invalide="$errors->has('nom')" class="w-full" />
                    @error('nom') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="debut" class="mb-1.5 block text-[13px] font-medium">Début</label>
                    <x-ui.input id="debut" type="date" wire:model="debut" :invalide="$errors->has('debut')" class="w-full" />
                    @error('debut') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="fin" class="mb-1.5 block text-[13px] font-medium">Fin</label>
                    <x-ui.input id="fin" type="date" wire:model="fin" :invalide="$errors->has('fin')" class="w-full" />
                    @error('fin') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-ui.card>

        <x-ui.card :titre="'Reprise depuis '.$precedente">
            <p class="text-[13px] text-text-muted">Choisissez ce qui est repris. Rien n’est repris automatiquement.</p>
            <div class="mt-2 flex flex-col">
                @foreach ($choix as $cle => $libelle)
                    <x-ui.checkbox wire:model="reprise.{{ $cle }}">{{ $libelle }}</x-ui.checkbox>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.alert etat="info" class="flex items-center gap-2">
            <x-ui.icon nom="clock" />
            Les élèves ne changent pas de classe automatiquement : les promotions sont appliquées séparément, à partir de décisions validées.
        </x-ui.alert>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.annees.index')">Annuler</x-ui.button>
        <x-ui.button wire:click="creer">Créer l’année</x-ui.button>
    </div>
</div>
