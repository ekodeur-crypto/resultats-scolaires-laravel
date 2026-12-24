{{-- Liste de noms que l'école complète : groupes de matières, rubriques, cases à cocher. --}}
<h3 class="mt-6 text-sm font-semibold">{{ $titre }}</h3>
@foreach ($mise[$liste] as $i => $ligne)
    <div wire:key="{{ $liste }}-{{ $ligne['cle'] }}" class="mt-2 flex items-start gap-2">
        <x-ui.input wire:model.live.blur="mise.{{ $liste }}.{{ $i }}.libelle" aria-label="{{ $titre }} : nom" class="min-w-0 flex-1" />
        <x-ui.button variante="discret" wire:click="retirerLigne('{{ $liste }}', {{ $i }})" aria-label="Retirer : {{ $ligne['libelle'] }}"><x-ui.icon nom="x" /></x-ui.button>
    </div>
@endforeach
<x-ui.button variante="secondaire" taille="sm" class="mt-3" wire:click="ajouterLigne('{{ $liste }}')"><x-ui.icon nom="plus" /> {{ $ajouter }}</x-ui.button>
