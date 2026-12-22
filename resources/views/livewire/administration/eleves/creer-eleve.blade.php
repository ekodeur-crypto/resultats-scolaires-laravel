{{-- Nouvel élève (maquette « Nouvel élève »). Composant : App\Livewire\Administration\Eleves\CreerEleve. --}}
<div>
    <x-ui.entete-page titre="Nouvel élève" :retour="route('administration.eleves.index')" retour-libelle="Élèves" />

    <x-ui.statut />

    @if ($doublon)
        <x-ui.alert etat="alerte" class="mt-6 flex items-center gap-2">
            <x-ui.icon nom="alert" />
            Un élève nommé {{ $doublon['nom'] }}, né le {{ $dateDoublon }}, existe déjà. Vérifiez avant de continuer pour éviter un doublon.
        </x-ui.alert>
    @endif

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Identité">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field pour="nom" libelle="Nom">
                    <x-ui.input id="nom" wire:model.live.debounce.400ms="nom" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="prenoms" libelle="Prénoms">
                    <x-ui.input id="prenoms" wire:model.live.debounce.400ms="prenoms" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="naissance" libelle="Date de naissance">
                    <x-ui.date id="naissance" wire:model.live="naissance" />
                </x-ui.field>
                <x-ui.field pour="sexe" libelle="Sexe">
                    <x-ui.select id="sexe" :options="$sexes" wire:model="sexe" />
                </x-ui.field>
                <x-ui.field pour="lieu" libelle="Lieu de naissance">
                    <x-ui.input id="lieu" wire:model="lieu" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="matricule" libelle="Matricule">
                    <x-ui.input id="matricule" placeholder="Généré automatiquement" disabled class="w-full" />
                </x-ui.field>
            </div>
        </x-ui.card>

        <x-ui.card titre="Inscription">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field pour="niveau" libelle="Niveau">
                    <x-ui.select id="niveau" :options="$niveaux" wire:model="niveau" />
                </x-ui.field>
                <x-ui.field pour="classe" libelle="Classe">
                    <x-ui.select id="classe" :options="$classes" wire:model="classe" />
                </x-ui.field>
                <x-ui.field pour="annee" libelle="Année scolaire">
                    <x-ui.select id="annee" :options="$annees" wire:model="annee" />
                </x-ui.field>
            </div>
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.eleves.index')">Annuler</x-ui.button>
        <x-ui.button wire:click="enregistrer">Enregistrer l’élève</x-ui.button>
    </div>
</div>
