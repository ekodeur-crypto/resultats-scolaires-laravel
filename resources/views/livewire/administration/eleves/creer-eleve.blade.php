{{-- Nouvel élève (maquette « Nouvel élève »). Composant : App\Livewire\Administration\Eleves\CreerEleve. --}}
<div>
    <x-ui.entete-page titre="Nouvel élève" :retour="route('administration.eleves.index')" retour-libelle="Élèves" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    @if ($doublon)
        <x-ui.alert etat="alerte" class="mt-6 flex items-center gap-2">
            <x-ui.icon nom="alert" />
            Un élève nommé {{ $doublon['nom'] }}, né le {{ $dateDoublon }}, existe déjà. Vérifiez avant de continuer pour éviter un doublon.
        </x-ui.alert>
    @endif

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Identité">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="nom" class="mb-1.5 block text-[13px] font-medium">Nom</label>
                    <x-ui.input id="nom" wire:model.live.debounce.400ms="nom" :invalide="$errors->has('nom')" class="w-full" />
                    @error('nom') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="prenoms" class="mb-1.5 block text-[13px] font-medium">Prénoms</label>
                    <x-ui.input id="prenoms" wire:model.live.debounce.400ms="prenoms" :invalide="$errors->has('prenoms')" class="w-full" />
                    @error('prenoms') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="naissance" class="mb-1.5 block text-[13px] font-medium">Date de naissance</label>
                    <x-ui.input id="naissance" type="date" wire:model.live="naissance" :invalide="$errors->has('naissance')" class="w-full" />
                    @error('naissance') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sexe" class="mb-1.5 block text-[13px] font-medium">Sexe</label>
                    <x-ui.select id="sexe" :options="$sexes" wire:model="sexe" />
                </div>
                <div>
                    <label for="lieu" class="mb-1.5 block text-[13px] font-medium">Lieu de naissance</label>
                    <x-ui.input id="lieu" wire:model="lieu" :invalide="$errors->has('lieu')" class="w-full" />
                    @error('lieu') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="matricule" class="mb-1.5 block text-[13px] font-medium">Matricule</label>
                    <x-ui.input id="matricule" placeholder="Généré automatiquement" disabled class="w-full" />
                </div>
            </div>
        </x-ui.card>

        <x-ui.card titre="Inscription">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="niveau" class="mb-1.5 block text-[13px] font-medium">Niveau</label>
                    <x-ui.select id="niveau" :options="$niveaux" wire:model="niveau" />
                </div>
                <div>
                    <label for="classe" class="mb-1.5 block text-[13px] font-medium">Classe</label>
                    <x-ui.select id="classe" :options="$classes" wire:model="classe" />
                </div>
                <div>
                    <label for="annee" class="mb-1.5 block text-[13px] font-medium">Année scolaire</label>
                    <x-ui.select id="annee" :options="$annees" wire:model="annee" />
                </div>
            </div>
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.eleves.index')">Annuler</x-ui.button>
        <x-ui.button wire:click="enregistrer">Enregistrer l’élève</x-ui.button>
    </div>
</div>
