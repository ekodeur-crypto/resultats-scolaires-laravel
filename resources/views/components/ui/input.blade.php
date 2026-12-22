{{--
    Champ de saisie d'une ligne (texte, nombre, e-mail…) aux dimensions des maquettes.

    Usage :
        <x-ui.input id="note-e1" inputmode="decimal" wire:model.live.blur="saisies.e1.note" :invalide="$manque" class="w-22 text-right" />

    - `invalide`  bordure d'alerte + aria-invalid ; automatique si la propriété de wire:model est en erreur
                  (le message vient de x-ui.field ou x-ui.erreur) ;
    - `taille`    md (40 px, par défaut) ou lg (56 px, saisie sur téléphone).
--}}
@props(['type' => 'text', 'invalide' => false, 'taille' => 'md'])

@php(['invalide' => $invalide, 'decritPar' => $decritPar] = \App\Support\EtatChamp::pour($attributes, $errors ?? null, $invalide))

<input type="{{ $type }}"
       @if ($invalide) aria-invalid="true" @endif
       @if ($decritPar) aria-describedby="{{ $decritPar }}" @endif
       {{ $attributes->except('aria-describedby')->class([
           'rounded-md border bg-surface px-3 text-text placeholder:text-text-subtle',
           'disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-text-subtle',
           'h-10 text-sm' => $taille === 'md',
           'h-14 text-xl' => $taille === 'lg',
           'border-alerte' => $invalide,
           'border-line-field hover:border-ink-500' => ! $invalide,
       ]) }}>
