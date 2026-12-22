{{-- Nouvel utilisateur (maquette « Nouvel utilisateur »). Composant : App\Livewire\Administration\Acces\CreerUtilisateur. --}}
<div>
    <x-ui.entete-page titre="Nouvel utilisateur" :retour="route('administration.acces.index')" retour-libelle="Utilisateurs" />

    <x-ui.statut />

    <x-ui.card titre="Compte" class="mt-6">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field pour="nom" libelle="Nom complet">
                <x-ui.input id="nom" wire:model="nom" autocomplete="name" class="w-full" />
            </x-ui.field>
            <x-ui.field pour="courriel" libelle="Courriel">
                <x-ui.input id="courriel" type="email" wire:model="courriel" autocomplete="email" class="w-full" />
            </x-ui.field>
            <x-ui.field pour="profil" libelle="Profil">
                <x-ui.select id="profil" :options="$profils" wire:model="profil" />
            </x-ui.field>
            <x-ui.field pour="telephone" libelle="Téléphone">
                <x-ui.input id="telephone" type="tel" inputmode="tel" placeholder="+228" wire:model="telephone" autocomplete="tel" class="w-full" />
            </x-ui.field>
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
