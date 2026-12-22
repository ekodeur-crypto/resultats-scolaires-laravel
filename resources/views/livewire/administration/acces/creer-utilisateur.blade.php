{{-- Nouvel utilisateur (maquette « Nouvel utilisateur »). Composant : App\Livewire\Administration\Acces\CreerUtilisateur. --}}
<div>
    <x-ui.entete-page titre="Nouvel utilisateur" :retour="route('administration.acces.index')" retour-libelle="Utilisateurs" />

    @if ($cree)
        <x-ui.alert etat="succes" class="mt-6">Le compte de {{ $cree['nom'] }} est créé.</x-ui.alert>
        <x-ui.acces-provisoire :identifiant="$cree['identifiant']" :mot-de-passe="$cree['motDePasse']" class="mt-4" />

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <x-ui.button variante="secondaire" wire:click="autre">Créer un autre compte</x-ui.button>
            @page('administration.acces.utilisateurs.show')
                <x-ui.button :href="route('administration.acces.utilisateurs.show', $cree['id'])">Ouvrir le compte</x-ui.button>
            @endpage
        </div>
    @else
        <form wire:submit="creer" novalidate>
            <x-ui.card titre="Compte" class="mt-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    @include('livewire.administration.acces.champs-compte')
                    <x-ui.field pour="profil" libelle="Profil">
                        <x-ui.select id="profil" :options="$profils" wire:model="profil" />
                    </x-ui.field>
                </div>
            </x-ui.card>

            <x-ui.alert etat="info" class="mt-4 flex items-center gap-2">
                <x-ui.icon nom="key" />
                Un mot de passe provisoire s’affichera après la création, à remettre à la personne.
            </x-ui.alert>

            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button variante="secondaire" :href="route('administration.acces.index')">Annuler</x-ui.button>
                <x-ui.button type="submit">Créer le compte</x-ui.button>
            </div>
        </form>
    @endif
</div>
