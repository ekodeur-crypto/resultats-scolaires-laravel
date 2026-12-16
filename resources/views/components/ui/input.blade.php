{{--
    Champ de saisie d'une ligne (texte, nombre, e-mail…) aux dimensions des maquettes.

    Usage :
        <x-ui.input id="note-e1" inputmode="decimal" wire:model.blur="saisies.e1.note" :invalide="$manque" class="w-22 text-right" />

    - `invalide`  bordure d'alerte + aria-invalid (le message d'explication reste à écrire à côté,
                  relié par aria-describedby) ;
    - `taille`    md (40 px, par défaut) ou lg (56 px, saisie sur téléphone).
--}}
@props(['type' => 'text', 'invalide' => false, 'taille' => 'md'])

<input type="{{ $type }}"
       @if ($invalide) aria-invalid="true" @endif
       {{ $attributes->class([
           'rounded-md border bg-surface px-3 text-text placeholder:text-text-subtle',
           'disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-text-subtle',
           'h-10 text-sm' => $taille === 'md',
           'h-14 text-xl' => $taille === 'lg',
           'border-alerte' => $invalide,
           'border-line-field hover:border-ink-500' => ! $invalide,
       ]) }}>
