{{--
    Sélecteur (liste déroulante) — remplace le <select> natif. Logique : resources/js/composants/selecteur.js.

    Usage :
        <label for="examen">Examen</label>
        <x-ui.select id="examen" :options="['t1' => 'Trimestre 1', 't2' => 'Trimestre 2']" wire:model.live="examen" />

    - `options`     tableau valeur => libellé (l'ordre est conservé) ;
    - `valeur`      valeur initiale si on n'utilise pas wire:model / x-model ;
    - `name`        ajoute un champ caché, pour un formulaire classique ;
    - `invalide`    bordure d'alerte ; automatique si la propriété de wire:model est en erreur ;
    - `taille`      md (40 px, par défaut), sm (32 px) ou lg (44 px, espaces élève et parent)

    Répartition des attributs : wire:key, wire:model, x-model et class vont sur l'enveloppe (où vit la
    valeur) ; id, aria-*, disabled… vont sur le bouton, pour qu'un <label for> le désigne.
--}}
@props([
    'options' => [],
    'valeur' => null,
    'placeholder' => 'Choisir…',
    'name' => null,
    'invalide' => false,
    'taille' => 'md',
])

@php
    $liste = collect($options)
        ->map(fn ($libelle, $cle) => ['valeur' => (string) $cle, 'libelle' => (string) $libelle])
        ->values();
    if ($liste->isEmpty()) {
        $placeholder = 'Aucun choix disponible';
    }
    $valeur = $valeur === null ? null : (string) $valeur;
    $libelleInitial = $liste->firstWhere('valeur', $valeur)['libelle'] ?? null;

    $attributsEnveloppe = $attributes->filter(fn ($v, $cle) => str_starts_with($cle, 'wire:model') || str_starts_with($cle, 'x-model') || in_array($cle, ['class', 'wire:key'], true));
    $attributsBouton = $attributes->except([...array_keys($attributsEnveloppe->getAttributes()), 'aria-describedby']);
    ['invalide' => $invalide, 'decritPar' => $decritPar] = \App\Support\EtatChamp::pour($attributes, $errors ?? null, $invalide);
@endphp

<div x-data="selecteur({ options: @js($liste), valeur: @js($valeur), placeholder: @js($placeholder) })"
     x-modelable="valeur"
     x-id="['selecteur']"
     @click.outside="ouvert && fermer(false)"
     {{ $attributsEnveloppe->class('relative') }}>

    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="valeur ?? ''" value="{{ $valeur }}">
    @endif

    {{-- Le bouton : affiche la valeur choisie, ouvre la liste --}}
    <button type="button" x-ref="bouton"
            role="combobox" aria-haspopup="listbox"
            :aria-expanded="ouvert.toString()"
            :aria-controls="$id('selecteur')"
            :aria-activedescendant="ouvert && actif >= 0 ? $id('selecteur') + '-' + actif : null"
            @click="basculer()"
            @keydown="touche($event)"
            @disabled($liste->isEmpty())
            @if ($invalide) aria-invalid="true" @endif
            @if ($decritPar) aria-describedby="{{ $decritPar }}" @endif
            {{ $attributsBouton->class([
                'flex w-full items-center justify-between gap-2 rounded-md border bg-surface px-3 text-left',
                'disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-text-subtle',
                'h-8 text-[13px]' => $taille === 'sm',
                'h-11 text-sm' => $taille === 'lg',
                'h-10 text-sm' => ! in_array($taille, ['sm', 'lg'], true),
                'border-alerte' => $invalide,
                'border-line-field hover:border-ink-500' => ! $invalide,
            ]) }}>
        <span class="truncate" :class="libelle === null && 'text-text-subtle'" x-text="libelle ?? placeholder">{{ $libelleInitial ?? $placeholder }}</span>
        <x-ui.icon nom="chevrons-up-down" class="text-text-subtle" />
    </button>

    {{-- La liste : position fixe calculée depuis le bouton (pas coupée par un tableau qui défile) --}}
    <ul x-ref="liste" x-show="ouvert" x-cloak
        :id="$id('selecteur')" role="listbox"
        :style="`top: ${position.top}px; left: ${position.left}px; min-width: ${position.width}px`"
        class="fixed z-50 max-h-64 overflow-y-auto rounded-md border border-line bg-surface p-1 shadow-flotte">
        <template x-for="(option, index) in options" :key="option.valeur">
            <li role="option"
                :id="$id('selecteur') + '-' + index"
                :aria-selected="estChoisie(option).toString()"
                @click="choisir(index)"
                @mousemove="actif = index"
                :class="{ 'bg-surface-muted': actif === index, 'font-medium text-brand-700': estChoisie(option) }"
                class="flex h-9 cursor-pointer items-center justify-between gap-3 rounded-sm px-3 text-sm">
                <span class="truncate" x-text="option.libelle"></span>
                <x-ui.icon nom="check" x-show="estChoisie(option)" />
            </li>
        </template>
    </ul>
</div>
