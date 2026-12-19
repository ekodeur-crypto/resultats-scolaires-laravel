{{-- Nouvel utilisateur (maquette « Nouvel utilisateur »). Composant : App\Livewire\Administration\Acces\CreerUtilisateur. --}}
<div>
    <x-ui.entete-page titre="Nouvel utilisateur" :retour="route('administration.acces.index')" retour-libelle="Utilisateurs" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <x-ui.card titre="Compte" class="mt-6">
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="nom" class="mb-1.5 block text-[13px] font-medium">Nom complet</label>
                <x-ui.input id="nom" wire:model="nom" autocomplete="name" :invalide="$errors->has('nom')" class="w-full" />
                @error('nom') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="courriel" class="mb-1.5 block text-[13px] font-medium">Courriel</label>
                <x-ui.input id="courriel" type="email" wire:model="courriel" autocomplete="email" :invalide="$errors->has('courriel')" class="w-full" />
                @error('courriel') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="profil" class="mb-1.5 block text-[13px] font-medium">Profil</label>
                <x-ui.select id="profil" :options="$profils" wire:model="profil" :invalide="$errors->has('profil')" />
                @error('profil') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="telephone" class="mb-1.5 block text-[13px] font-medium">Téléphone</label>
                <x-ui.input id="telephone" type="tel" inputmode="tel" placeholder="+228" wire:model="telephone" autocomplete="tel" :invalide="$errors->has('telephone')" class="w-full" />
                @error('telephone') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
            </div>
        </div>
    </x-ui.card>

    <x-ui.alert etat="info" class="mt-4 flex items-center gap-2">
        <x-ui.icon nom="clock" />
        Le compte est créé sans mot de passe. L’utilisateur reçoit une invitation pour définir le sien.
    </x-ui.alert>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.acces.index')">Annuler</x-ui.button>
        <x-ui.button wire:click="creer">Créer et inviter</x-ui.button>
    </div>
</div>
