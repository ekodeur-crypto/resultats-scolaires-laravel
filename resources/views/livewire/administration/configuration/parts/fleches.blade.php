{{-- Monter / descendre une ligne de l'éditeur du bulletin, au clavier comme à la souris. --}}
<span wire:sort:ignore class="flex shrink-0">
    <x-ui.button variante="discret" taille="sm" wire:click="decaler('{{ $liste }}', {{ $i }}, -1)" :disabled="$i === 0" aria-label="Monter : {{ $libelle }}"><x-ui.icon nom="chevron-down" class="rotate-180" /></x-ui.button>
    <x-ui.button variante="discret" taille="sm" wire:click="decaler('{{ $liste }}', {{ $i }}, 1)" :disabled="$i === $nombre - 1" aria-label="Descendre : {{ $libelle }}"><x-ui.icon nom="chevron-down" /></x-ui.button>
</span>
