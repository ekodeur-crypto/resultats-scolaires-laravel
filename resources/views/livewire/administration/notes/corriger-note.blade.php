{{-- Correction d'une note verrouillée (maquette 25). Composant : App\Livewire\Administration\Notes\CorrigerNote. --}}
<div>
    <x-ui.entete-page titre="Corriger une note verrouillée" :sous-titre="$examen" :retour="route('administration.notes.index')" retour-libelle="Notes" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <x-ui.alert etat="alerte" class="mt-6 flex items-center gap-2">
        <x-ui.icon nom="alert" />
        Cette note est verrouillée. La correction est autorisée avec un motif. L’ancienne valeur et l’auteur d’origine sont conservés.
    </x-ui.alert>

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Note à corriger">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="classe" class="mb-1.5 block text-[13px] font-medium">Classe</label>
                    <x-ui.select id="classe" :options="$donnees['classes']" wire:model="classe" />
                </div>
                <div>
                    <label for="eleve" class="mb-1.5 block text-[13px] font-medium">Élève</label>
                    <x-ui.select id="eleve" :options="$donnees['eleves']" wire:model="eleve" />
                </div>
                <div>
                    <label for="matiere" class="mb-1.5 block text-[13px] font-medium">Matière</label>
                    <x-ui.select id="matiere" :options="$donnees['matieres']" wire:model="matiere" />
                </div>
                <div>
                    <label for="evaluation" class="mb-1.5 block text-[13px] font-medium">Évaluation</label>
                    <x-ui.select id="evaluation" :options="$donnees['evaluations']" wire:model="evaluation" />
                </div>
                <div>
                    <label for="valeur-actuelle" class="mb-1.5 block text-[13px] font-medium">Valeur actuelle</label>
                    <x-ui.input id="valeur-actuelle" value="{{ $donnees['valeur_actuelle'] }}" disabled aria-describedby="aide-valeur" class="w-full" />
                    <p id="aide-valeur" class="mt-1 text-xs text-text-muted">Elle reste consultable dans l’historique.</p>
                </div>
                <div>
                    <label for="nouvelle-valeur" class="mb-1.5 block text-[13px] font-medium">Nouvelle valeur</label>
                    <x-ui.input id="nouvelle-valeur" inputmode="decimal" autocomplete="off" placeholder="Sur {{ $donnees['bareme'] }}"
                                wire:model="nouvelleValeur" :invalide="$errors->has('nouvelleValeur')" class="w-full" />
                    @error('nouvelleValeur') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-ui.card>

        <x-ui.card titre="Justification">
            <label for="motif" class="mb-1.5 block text-[13px] font-medium">Motif de la correction (obligatoire)</label>
            <x-ui.textarea id="motif" wire:model="motif" placeholder="Expliquez pourquoi cette note doit être corrigée." :invalide="$errors->has('motif')" />
            @error('motif') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror

            <x-ui.checkbox wire:model="informer" class="mt-3">Informer l’enseignant concerné</x-ui.checkbox>
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.notes.index')">Annuler</x-ui.button>
        <x-ui.button wire:click="enregistrer">Enregistrer la correction</x-ui.button>
    </div>
</div>
