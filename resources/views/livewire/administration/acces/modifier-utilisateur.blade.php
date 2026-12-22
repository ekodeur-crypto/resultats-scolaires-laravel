{{-- Modifier un compte. Composant : App\Livewire\Administration\Acces\ModifierUtilisateur. --}}
<div>
    <x-ui.entete-page titre="Modifier le compte" :retour="route('administration.acces.utilisateurs.show', $compteId)" retour-libelle="Fiche du compte" />

    <form wire:submit="enregistrer" novalidate>
        <x-ui.card titre="Compte" class="mt-6">
            <div class="grid gap-4 sm:grid-cols-2">
                @include('livewire.administration.acces.champs-compte')
            </div>
        </x-ui.card>

        <div class="mt-6 flex justify-end gap-3">
            <x-ui.button variante="secondaire" :href="route('administration.acces.utilisateurs.show', $compteId)">Annuler</x-ui.button>
            <x-ui.button type="submit">Enregistrer</x-ui.button>
        </div>
    </form>
</div>
