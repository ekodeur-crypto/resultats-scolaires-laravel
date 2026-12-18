{{-- Demande de correction après publication (maquette 35). Composant : App\Livewire\Administration\Publication\DemanderCorrection. --}}
<div>
    <x-ui.entete-page titre="Demande de correction" sous-titre="Après publication" :retour="route('administration.publication.historique')" retour-libelle="Publications" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <x-ui.alert etat="alerte" class="mt-6 flex items-center gap-2">
        <x-ui.icon nom="alert" />
        Une correction après publication suit une procédure exceptionnelle. La publication précédente est conservée.
    </x-ui.alert>

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Résultat concerné">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="publication" class="mb-1.5 block text-[13px] font-medium">Publication</label>
                    <x-ui.select id="publication" :options="$donnees['publications']" wire:model="publication" />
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
                    <label for="valeur-actuelle" class="mb-1.5 block text-[13px] font-medium">Valeur actuelle</label>
                    <x-ui.input id="valeur-actuelle" value="{{ $donnees['valeur_actuelle'] }}" disabled class="w-full" />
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
            <label for="motif" class="mb-1.5 block text-[13px] font-medium">Motif (obligatoire)</label>
            <x-ui.textarea id="motif" wire:model="motif" :invalide="$errors->has('motif')" />
            @error('motif') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
        </x-ui.card>

        <x-ui.card titre="Étapes">
            <ol class="space-y-3">
                @foreach ($etapes as $numero => $etape)
                    <li class="flex items-center gap-3 text-sm">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-semibold text-brand-700">{{ $numero + 1 }}</span>
                        {{ $etape }}
                    </li>
                @endforeach
            </ol>
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.publication.historique')">Annuler</x-ui.button>
        <x-ui.button wire:click="envoyer">Envoyer la demande</x-ui.button>
    </div>
</div>
