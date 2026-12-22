{{-- Changement de classe (maquette « Changement de classe »). Composant : App\Livewire\Administration\Eleves\ChangerClasse. --}}
<div>
    <x-ui.entete-page titre="Changer de classe" :sous-titre="$fiche['nom'].' · '.$fiche['classe']" :retour="route('administration.eleves.show', $fiche['slug'])" retour-libelle="Dossier élève" />

    <x-ui.statut />

    <x-ui.alert etat="info" class="mt-6 flex items-center gap-2">
        <x-ui.icon nom="clock" />
        L’historique des notes de la classe d’origine est conservé. Les notes futures seront rattachées à la nouvelle classe.
    </x-ui.alert>

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Nouvelle classe">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field pour="classe" libelle="Classe">
                    <x-ui.select id="classe" :options="$classes" wire:model="classe" />
                </x-ui.field>
                <x-ui.field pour="date-effet" libelle="Date d’effet" cle="dateEffet">
                    <x-ui.date id="date-effet" wire:model="dateEffet" />
                </x-ui.field>
            </div>
        </x-ui.card>

        <x-ui.card titre="Justification">
            <x-ui.field pour="motif" libelle="Motif (obligatoire)">
                <x-ui.textarea id="motif" wire:model="motif" />
            </x-ui.field>
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.eleves.show', $fiche['slug'])">Annuler</x-ui.button>
        <x-ui.button wire:click="confirmer">Confirmer le changement</x-ui.button>
    </div>
</div>
