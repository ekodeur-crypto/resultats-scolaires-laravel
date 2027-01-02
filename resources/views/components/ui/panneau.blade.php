{{--
    Panneau latéral : un formulaire ou un détail s'ouvre par-dessus la liste, sans faire
    défiler la page. Sur téléphone, il monte depuis le bas.

        @if ($ouvert)
            <x-ui.panneau titre="Dates des périodes" sur-annuler="$wire.annuler()">
                …
                <x-slot:actions>
                    <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                    <x-ui.button wire:click="enregistrer">Enregistrer</x-ui.button>
                </x-slot:actions>
            </x-ui.panneau>
        @endif

    Annuler abandonne la saisie. Échap, le fond ou la croix demandent confirmation
    seulement si un champ a changé.
--}}
@props(['titre', 'surAnnuler' => null])

@php($idTitre = 'panneau-'.md5($titre))

<div data-panneau class="fixed inset-0 z-40"
     x-data="panneau" x-trap.inert.noscroll="true"
     @if ($surAnnuler) @keydown.escape.stop="fermer(() => {{ $surAnnuler }})" @endif>
    <div class="absolute inset-0 bg-ink-950/30" aria-hidden="true" @if ($surAnnuler) @click="fermer(() => {{ $surAnnuler }})" @endif></div>

    <aside role="dialog" aria-modal="true" aria-labelledby="{{ $idTitre }}"
           {{ $attributes->class('absolute inset-x-0 bottom-0 flex max-h-[90dvh] flex-col rounded-t-lg border border-line bg-surface shadow-flotte sm:inset-y-0 sm:left-auto sm:right-0 sm:max-h-none sm:w-full sm:max-w-lg sm:rounded-none sm:border-y-0 sm:border-r-0') }}>
        <header class="flex items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-5">
            <h2 id="{{ $idTitre }}" class="wrap-anywhere text-base font-semibold">{{ $titre }}</h2>
            @if ($surAnnuler)
                <button type="button" x-ref="fermer" x-show="!confirmation"
                        class="flex size-11 shrink-0 items-center justify-center rounded-md text-text-muted hover:bg-surface-muted"
                        @click="fermer(() => {{ $surAnnuler }})"
                        aria-label="Fermer le panneau">
                    <x-ui.icon nom="x" />
                </button>
            @endif
        </header>

        <div x-ref="contenu" x-init="ouvrirEtape()" x-show="!confirmation" class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-4 sm:px-5">
            <x-ui.toasts local />
            @if ($errors->any())
                <span hidden wire:key="erreur-{{ \Illuminate\Support\Str::random(8) }}" x-init="$nextTick(() => ciblerErreur())"></span>
            @endif
            {{ $slot }}
        </div>

        @isset($actions)
            <footer x-show="!confirmation" class="flex shrink-0 flex-wrap justify-end gap-2 border-t border-line px-4 py-4 sm:px-5">
                {{ $actions }}
            </footer>
        @endisset
        @if ($surAnnuler)
            <div x-show="confirmation" x-cloak class="overflow-y-auto p-5">
                <p id="{{ $idTitre }}-abandon" class="font-medium">Abandonner la saisie ? Les modifications ne seront pas enregistrées.</p>
                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <x-ui.button variante="secondaire" x-ref="continuer" aria-describedby="{{ $idTitre }}-abandon" x-on:click="continuer()">Continuer la saisie</x-ui.button>
                    <x-ui.button variante="danger" x-on:click="{{ $surAnnuler }}">Abandonner</x-ui.button>
                </div>
            </div>
        @endif
    </aside>
</div>
