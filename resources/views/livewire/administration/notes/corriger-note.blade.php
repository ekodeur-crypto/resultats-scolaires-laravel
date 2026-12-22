{{-- Correction d'une note verrouillée (maquette 25). Composant : App\Livewire\Administration\Notes\CorrigerNote. --}}
<div>
    <x-ui.entete-page titre="Corriger une note verrouillée" :sous-titre="$examen" :retour="route('administration.notes.index')" retour-libelle="Notes" />

    <x-ui.statut />

    <x-ui.alert etat="alerte" class="mt-6 flex items-center gap-2">
        <x-ui.icon nom="alert" />
        Cette note est verrouillée. La correction est autorisée avec un motif. L’ancienne valeur et l’auteur d’origine sont conservés.
    </x-ui.alert>

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Note à corriger">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field pour="classe" libelle="Classe">
                    <x-ui.select id="classe" :options="$donnees['classes']" wire:model="classe" />
                </x-ui.field>
                <x-ui.field pour="eleve" libelle="Élève">
                    <x-ui.select id="eleve" :options="$donnees['eleves']" wire:model="eleve" />
                </x-ui.field>
                <x-ui.field pour="matiere" libelle="Matière">
                    <x-ui.select id="matiere" :options="$donnees['matieres']" wire:model="matiere" />
                </x-ui.field>
                <x-ui.field pour="evaluation" libelle="Évaluation">
                    <x-ui.select id="evaluation" :options="$donnees['evaluations']" wire:model="evaluation" />
                </x-ui.field>
                <x-ui.field pour="valeur-actuelle" libelle="Valeur actuelle" aide="Elle reste consultable dans l’historique.">
                    <x-ui.input id="valeur-actuelle" value="{{ $donnees['valeur_actuelle'] }}" disabled aria-describedby="valeur-actuelle-aide" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="nouvelle-valeur" libelle="Nouvelle valeur" cle="nouvelleValeur">
                    <x-ui.input id="nouvelle-valeur" inputmode="decimal" autocomplete="off" placeholder="Sur {{ $donnees['bareme'] }}"
                                wire:model="nouvelleValeur" class="w-full" />
                </x-ui.field>
            </div>
        </x-ui.card>

        <x-ui.card titre="Justification">
            <x-ui.field pour="motif" libelle="Motif de la correction (obligatoire)">
                <x-ui.textarea id="motif" wire:model="motif" placeholder="Expliquez pourquoi cette note doit être corrigée." />
            </x-ui.field>

            <x-ui.checkbox wire:model="informer" class="mt-3">Informer l’enseignant concerné</x-ui.checkbox>
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.notes.index')">Annuler</x-ui.button>
        <x-ui.button wire:click="enregistrer">Enregistrer la correction</x-ui.button>
    </div>
</div>
