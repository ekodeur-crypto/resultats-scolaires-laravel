{{--
    Bouton radio aux couleurs de la marque — remplace l'apparence native.
    Comme x-ui.checkbox : un vrai <input type="radio"> dont seule l'apparence est redessinée.

    Deux formes :
    - par défaut : rond + libellé ;
    - `pilule` : le libellé entier devient une pastille cliquable (saisie sur téléphone,
      maquette 15) ; le rond est masqué, la pastille choisie passe en bleu (has-checked).

    Usage :
        <x-ui.radio name="quand" value="maintenant" wire:model.live="quand">Maintenant</x-ui.radio>
        <x-ui.radio pilule name="statut" value="present" wire:model.live="statut">Présent</x-ui.radio>

    `class` va sur le <label> ; les autres attributs sur l'<input>.
--}}
@props(['pilule' => false])

@if ($pilule)
    <label {{ $attributes->only('class')->class(
        'inline-flex h-10 cursor-pointer items-center rounded-full border border-line-field bg-surface px-4 text-[13px]
         hover:border-ink-500
         has-checked:border-brand-600 has-checked:bg-brand-100 has-checked:font-medium has-checked:text-brand-700
         has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-focus
         has-disabled:cursor-not-allowed has-disabled:opacity-50'
    ) }}>
        <input type="radio" {{ $attributes->except('class')->class('sr-only') }}>
        {{ $slot }}
    </label>
@else
    <label {{ $attributes->only('class')->class(
        'inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-sm has-disabled:cursor-not-allowed has-disabled:opacity-50'
    ) }}>
        <input type="radio" {{ $attributes->except('class')->class(
            'size-4.5 shrink-0 cursor-pointer appearance-none rounded-full border border-line-field bg-surface
             hover:border-ink-500 checked:border-5 checked:border-brand-600 disabled:cursor-not-allowed'
        ) }}>
        <span>{{ $slot }}</span>
    </label>
@endif
