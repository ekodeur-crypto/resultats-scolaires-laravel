{{-- Nouvelle année scolaire (maquette « Nouvelle année »). Composant : App\Livewire\Administration\Annees\CreerAnnee. --}}
<div>
    <x-ui.entete-page titre="Nouvelle année scolaire" :retour="route('administration.annees.index')" retour-libelle="Années scolaires" />

    <x-ui.statut />

    @error('general')
        <x-ui.alert etat="danger" class="mt-6">{{ $message }}</x-ui.alert>
    @enderror

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Période">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field pour="nom" libelle="Nom">
                    <x-ui.input id="nom" wire:model="nom" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="debut" libelle="Début">
                    <x-ui.date id="debut" wire:model="debut" />
                </x-ui.field>
                <x-ui.field pour="fin" libelle="Fin">
                    <x-ui.date id="fin" wire:model="fin" />
                </x-ui.field>
            </div>
        </x-ui.card>
            @if ($precedente)
        <x-ui.card :titre="'Reprise depuis '.$precedente">
            <p class="text-[13px] text-text-muted">Choisissez ce qui est repris. Rien n’est repris automatiquement.</p>
            <div class="mt-2 flex flex-col">
                @foreach ($choix as $cle => $libelle)
                    <x-ui.checkbox wire:model="reprise.{{ $cle }}">{{ $libelle }}</x-ui.checkbox>
                @endforeach
            </div>
        </x-ui.card>

            @endif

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
