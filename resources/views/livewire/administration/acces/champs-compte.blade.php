{{-- Champs communs à la création et à la modification d'un compte (App\Livewire\Concerns\SaisieCompte). --}}
<x-ui.field pour="nom" libelle="Nom complet">
    <x-ui.input id="nom" wire:model="nom" autocomplete="off" class="w-full" />
</x-ui.field>
<x-ui.field pour="identifiant" libelle="Identifiant de connexion" aide="Lettres sans accent, chiffres et signes . - _ @ +">
    <x-ui.input id="identifiant" wire:model="identifiant" autocomplete="off" autocapitalize="none" spellcheck="false" class="w-full" />
</x-ui.field>
<x-ui.field pour="courriel" libelle="Courriel (facultatif)" aide="Permet de récupérer seul son mot de passe.">
    <x-ui.input id="courriel" type="email" wire:model="courriel" autocomplete="off" class="w-full" />
</x-ui.field>
<x-ui.field pour="telephone" libelle="Téléphone (facultatif)">
    <x-ui.input id="telephone" type="tel" inputmode="tel" placeholder="+228" wire:model="telephone" autocomplete="off" class="w-full" />
</x-ui.field>
