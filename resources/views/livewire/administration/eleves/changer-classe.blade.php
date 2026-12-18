{{-- Changement de classe (maquette « Changement de classe »). Composant : App\Livewire\Administration\Eleves\ChangerClasse. --}}
<div>
    <x-ui.entete-page titre="Changer de classe" :sous-titre="$fiche['nom'].' · '.$fiche['classe']" :retour="route('administration.eleves.show', $fiche['slug'])" retour-libelle="Dossier élève" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <x-ui.alert etat="info" class="mt-6 flex items-center gap-2">
        <x-ui.icon nom="clock" />
        L’historique des notes de la classe d’origine est conservé. Les notes futures seront rattachées à la nouvelle classe.
    </x-ui.alert>

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Nouvelle classe">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="classe" class="mb-1.5 block text-[13px] font-medium">Classe</label>
                    <x-ui.select id="classe" :options="$classes" wire:model="classe" :invalide="$errors->has('classe')" />
                    @error('classe') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="date-effet" class="mb-1.5 block text-[13px] font-medium">Date d’effet</label>
                    <x-ui.input id="date-effet" type="date" wire:model="dateEffet" :invalide="$errors->has('dateEffet')" class="w-full" />
                    @error('dateEffet') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-ui.card>

        <x-ui.card titre="Justification">
            <label for="motif" class="mb-1.5 block text-[13px] font-medium">Motif (obligatoire)</label>
            <x-ui.textarea id="motif" wire:model="motif" :invalide="$errors->has('motif')" />
            @error('motif') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.eleves.show', $fiche['slug'])">Annuler</x-ui.button>
        <x-ui.button wire:click="confirmer">Confirmer le changement</x-ui.button>
    </div>
</div>
