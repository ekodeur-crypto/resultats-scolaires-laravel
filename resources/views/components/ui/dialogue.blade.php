{{--
    Boîte de dialogue de confirmation (modale). À afficher sous condition côté Livewire :

        @if ($confirmationOuverte)
            <x-ui.dialogue titre="Publier les résultats ?" sur-annuler="$wire.annuler()">
                Texte d'explication…
                <x-slot:actions>
                    <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                    <x-ui.button wire:click="publier">Publier</x-ui.button>
                </x-slot:actions>
            </x-ui.dialogue>
        @endif

    Le focus reste piégé dans la boîte (x-trap) et la page derrière ne défile plus ;
    Échap ou un clic sur le fond exécutent `sur-annuler` (expression Alpine).
--}}
@props(['titre', 'surAnnuler' => null])

@php($idTitre = 'dialogue-'.md5($titre))

<div class="fixed inset-0 z-40 flex items-center justify-center p-4"
     x-data x-trap.noscroll="true"
     @if ($surAnnuler) @keydown.escape.window="{{ $surAnnuler }}" @endif>
    <div class="absolute inset-0 bg-ink-950/30" aria-hidden="true" @if ($surAnnuler) @click="{{ $surAnnuler }}" @endif></div>

    <div role="dialog" aria-modal="true" aria-labelledby="{{ $idTitre }}"
         {{ $attributes->class('relative w-full max-w-md rounded-lg bg-surface p-6 shadow-flotte') }}>
        <h2 id="{{ $idTitre }}" class="text-base font-semibold">{{ $titre }}</h2>
        <div class="mt-2 text-[13px] text-text-muted">{{ $slot }}</div>

        @isset($actions)
            <div class="mt-5 flex justify-end gap-2">{{ $actions }}</div>
        @endisset
    </div>
</div>
