{{--
    Choix d'une date et d'une heure — remplace <input type="datetime-local">.
    Logique : resources/js/composants/date-heure.js. Valeur : « AAAA-MM-JJTHH:MM ».

    Usage :
        <label for="date-publication">Date de publication</label>
        <x-ui.date-heure id="date-publication" wire:model="dateProgrammee" :min="now()->toDateString()" />

    - `min`        premier jour sélectionnable (AAAA-MM-JJ) ; les jours avant sont grisés ;
    - `invalide`   bordure d'alerte ; automatique si la propriété de wire:model est en erreur ;
    - `avec-heure` false pour une date seule : utiliser x-ui.date.

    Comme x-ui.select : wire:model / x-model / class sur l'enveloppe, id et aria-* sur le bouton.
--}}
@props(['min' => null, 'placeholder' => 'Choisir une date', 'invalide' => false, 'avecHeure' => true])

@php
    $attributsEnveloppe = $attributes->filter(fn ($v, $cle) => str_starts_with($cle, 'wire:model') || str_starts_with($cle, 'x-model') || $cle === 'class');
    $attributsBouton = $attributes->filter(fn ($v, $cle) => ! str_starts_with($cle, 'wire:model') && ! str_starts_with($cle, 'x-model') && $cle !== 'class' && $cle !== 'aria-describedby');
    ['invalide' => $invalide, 'decritPar' => $decritPar] = \App\Support\EtatChamp::pour($attributes, $errors ?? null, $invalide);
    $heures = collect(range(0, 23))->mapWithKeys(fn ($h) => [sprintf('%02d', $h) => sprintf('%02d h', $h)])->all();
    $minutes = ['00' => '00', '15' => '15', '30' => '30', '45' => '45'];
    $annees = collect(range(now()->year + 5, now()->year - 40))->mapWithKeys(fn ($a) => [$a => $a])->all();
    $joursSemaine = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
@endphp

<div x-data="dateHeure({ valeur: null, min: @js($min), placeholder: @js($placeholder), avecHeure: @js($avecHeure) })"
     x-modelable="valeur"
     x-id="['date-heure']"
     @click.outside="ouvert && fermer(false)"
     @keydown.escape="if (ouvert) { $event.stopPropagation(); fermer() }"
     {{ $attributsEnveloppe->class('relative') }}>

    <button type="button" x-ref="bouton"
            aria-haspopup="dialog" :aria-expanded="ouvert.toString()" :aria-controls="$id('date-heure')"
            @click="ouvert ? fermer() : ouvrir()"
            @if ($invalide) aria-invalid="true" @endif
            @if ($decritPar) aria-describedby="{{ $decritPar }}" @endif
            {{ $attributsBouton->class([
                'flex h-10 w-full items-center gap-2 rounded-md border bg-surface px-3 text-left text-sm',
                'disabled:cursor-not-allowed disabled:bg-surface-sunken',
                'border-alerte' => $invalide,
                'border-line-field hover:border-ink-500' => ! $invalide,
            ]) }}>
        <x-ui.icon nom="calendar" class="text-text-subtle" />
        <span class="truncate" :class="libelle === null && 'text-text-subtle'" x-text="libelle ?? placeholder">{{ $placeholder }}</span>
    </button>

    {{-- Panneau : calendrier + heure --}}
    <div x-show="ouvert" x-cloak :id="$id('date-heure')" role="dialog" aria-label="{{ $avecHeure ? 'Choisir la date et l’heure' : 'Choisir la date' }}"
         :style="`top: ${position.top}px; left: ${position.left}px`"
         class="fixed z-50 max-h-[calc(100dvh-1rem)] w-80 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-lg border border-line bg-surface p-3 sm:p-4 shadow-flotte">

        {{-- En-tête : mois précédent / mois affiché / mois suivant --}}
        <div class="flex items-center justify-between">
            <button type="button" @click="changerMois(-1)" aria-label="Mois précédent"
                    class="flex size-9 items-center justify-center rounded-md text-text-muted hover:bg-surface-muted hover:text-text">
                <x-ui.icon nom="chevron-left" />
            </button>
            <div class="flex items-center gap-2">
                <p class="text-sm font-semibold" aria-live="polite" x-text="titreMois"></p>
                @unless ($avecHeure)
                    <x-ui.select :options="$annees" x-model="annee" taille="sm" class="w-24" aria-label="Année" />
                @endunless
            </div>
            <button type="button" @click="changerMois(1)" aria-label="Mois suivant"
                    class="flex size-9 items-center justify-center rounded-md text-text-muted hover:bg-surface-muted hover:text-text">
                <x-ui.icon nom="chevron-right" />
            </button>
        </div>

        {{-- Grille des jours : un seul jour atteignable par Tab, les flèches déplacent (tabindex mobile) --}}
        <div class="mt-3 grid grid-cols-7 gap-0.5 text-center" role="grid" x-ref="grille" @keydown="toucheGrille($event)">
            @foreach ($joursSemaine as $jour)
                <abbr title="{{ $jour }}" class="pb-1 text-xs font-medium text-text-subtle no-underline">{{ mb_strtoupper(mb_substr($jour, 0, 1)) }}</abbr>
            @endforeach
            <template x-for="jour in jours" :key="jour.cle">
                    <button type="button"
                            :data-jour="jour.cle"
                            :tabindex="jour.cle === jourFocus ? 0 : -1"
                            :aria-label="jour.libelle"
                            :aria-pressed="jour.choisi.toString()"
                            :disabled="jour.desactive"
                            @click="choisirJour(jour)"
                            @focus="jourFocus = jour.cle"
                            :class="{
                                'bg-brand-600 font-semibold text-white hover:bg-brand-700': jour.choisi,
                                'text-text-subtle': jour.horsMois && ! jour.choisi,
                                'ring-1 ring-inset ring-brand-600': jour.aujourdhui && ! jour.choisi,
                                'hover:bg-surface-muted': ! jour.choisi,
                            }"
                            class="chiffres flex h-9 items-center justify-center rounded-md text-sm disabled:cursor-not-allowed disabled:opacity-40"
                            x-text="jour.numero"></button>
            </template>
        </div>

        {{-- Heure : deux sélecteurs maison liés à l'état du panneau --}}
        @if ($avecHeure)
            <div class="mt-4 flex items-end gap-2 border-t border-line pt-4">
                <div class="flex-1">
                    <label :for="$id('date-heure') + '-h'" class="block text-[13px] font-medium text-text-muted">Heure</label>
                    <x-ui.select :options="$heures" x-model="heure" taille="sm" class="mt-1" x-bind:id="$id('date-heure') + '-h'" />
                </div>
                <div class="flex-1">
                    <label :for="$id('date-heure') + '-m'" class="block text-[13px] font-medium text-text-muted">Minutes</label>
                    <x-ui.select :options="$minutes" x-model="minute" taille="sm" class="mt-1" x-bind:id="$id('date-heure') + '-m'" />
                </div>
                <x-ui.button taille="sm" x-on:click="fermer()" x-bind:disabled="! date">Valider</x-ui.button>
            </div>
        @endif
    </div>
</div>
