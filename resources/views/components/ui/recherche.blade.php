{{--
    Champ de recherche avec sa loupe. Le libellé sert aussi de texte indicatif.

    Usage :
        <x-ui.recherche id="recherche-eleve" libelle="Rechercher par nom ou matricule"
                        wire:model.live.debounce.300ms="recherche" class="sm:w-72" />

    `class` règle la largeur de l'enveloppe ; les autres attributs vont sur le champ.
--}}
@props(['id', 'libelle'])

<div {{ $attributes->only('class')->class('relative w-full') }}>
    <label for="{{ $id }}" class="sr-only">{{ $libelle }}</label>
    <x-ui.icon nom="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-subtle" />
    <x-ui.input :id="$id" type="search" :placeholder="$libelle" {{ $attributes->except('class') }} class="w-full pl-9" />
</div>
