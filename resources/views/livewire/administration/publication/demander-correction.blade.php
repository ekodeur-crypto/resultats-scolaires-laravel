{{-- Demande de correction après publication (maquette 35). Composant : App\Livewire\Administration\Publication\DemanderCorrection. --}}
<div>
    <x-ui.entete-page titre="Demande de correction" sous-titre="Après publication" :retour="route('administration.publication.historique')" retour-libelle="Publications" />

    <x-ui.statut />

    <x-ui.alert etat="alerte" class="mt-6 flex items-center gap-2">
        <x-ui.icon nom="alert" />
        Une correction après publication suit une procédure exceptionnelle. La publication précédente est conservée.
    </x-ui.alert>

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Résultat concerné">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field pour="publication" libelle="Publication">
                    <x-ui.select id="publication" :options="$donnees['publications']" wire:model="publication" />
                </x-ui.field>
                <x-ui.field pour="eleve" libelle="Élève">
                    <x-ui.select id="eleve" :options="$donnees['eleves']" wire:model="eleve" />
                </x-ui.field>
                <x-ui.field pour="matiere" libelle="Matière">
                    <x-ui.select id="matiere" :options="$donnees['matieres']" wire:model="matiere" />
                </x-ui.field>
                <x-ui.field pour="valeur-actuelle" libelle="Valeur actuelle">
                    <x-ui.input id="valeur-actuelle" value="{{ $donnees['valeur_actuelle'] }}" disabled class="w-full" />
                </x-ui.field>
                <x-ui.field pour="nouvelle-valeur" libelle="Nouvelle valeur" cle="nouvelleValeur">
                    <x-ui.input id="nouvelle-valeur" inputmode="decimal" autocomplete="off" placeholder="Sur {{ $donnees['bareme'] }}"
                                wire:model="nouvelleValeur" class="w-full" />
                </x-ui.field>
            </div>
        </x-ui.card>

        <x-ui.card titre="Justification">
            <x-ui.field pour="motif" libelle="Motif (obligatoire)">
                <x-ui.textarea id="motif" wire:model="motif" />
            </x-ui.field>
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
