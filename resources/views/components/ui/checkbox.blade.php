{{--
    Case à cocher aux couleurs de la marque — remplace l'apparence native.
    On garde un vrai <input type="checkbox"> (clavier, lecteurs d'écran, wire:model) : seule son
    apparence est retirée (appearance-none) et redessinée, la coche est une icône posée dessus.

    Usage :
        <x-ui.checkbox wire:model="prevenir">Prévenir les élèves et les parents</x-ui.checkbox>
        <x-ui.checkbox value="6e-a" wire:model.live="classes" aria-label="Publier 6e A" />   (sans libellé visible)

    `class` va sur le <label> ; tous les autres attributs (wire:model, value, disabled…) sur l'<input>.
--}}
@php($avecLibelle = $slot->isNotEmpty())

<label {{ $attributes->only('class')->class([
    'inline-flex cursor-pointer items-center gap-2.5 text-sm',
    'has-disabled:cursor-not-allowed has-disabled:opacity-50',
    'min-h-11' => $avecLibelle,
]) }}>
    <span class="relative inline-flex size-4.5 shrink-0">
        <input type="checkbox" {{ $attributes->except('class')->class(
            'peer size-4.5 cursor-pointer appearance-none rounded-sm border border-line-field bg-surface
             checked:border-brand-600 checked:bg-brand-600 hover:border-ink-500 checked:hover:border-brand-700 checked:hover:bg-brand-700
             disabled:cursor-not-allowed'
        ) }}>
        <x-ui.icon nom="check" taille="size-3.5" class="pointer-events-none absolute inset-0 m-auto hidden stroke-3 text-white peer-checked:block" />
    </span>
    @if ($avecLibelle)
        <span>{{ $slot }}</span>
    @endif
</label>
