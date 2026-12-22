{{--
    Zone de texte de plusieurs lignes (motifs, justifications) aux dimensions des maquettes.

    Usage :
        <x-ui.field pour="motif" libelle="Motif (obligatoire)">
            <x-ui.textarea id="motif" wire:model="motif" placeholder="Expliquez pourquoi…" />
        </x-ui.field>

    - `invalide`  bordure d'alerte + aria-invalid ; automatique si la propriété de wire:model est en erreur.
--}}
@props(['invalide' => false])

@php(['invalide' => $invalide, 'decritPar' => $decritPar] = \App\Support\EtatChamp::pour($attributes, $errors ?? null, $invalide))

<textarea
    @if ($invalide) aria-invalid="true" @endif
    @if ($decritPar) aria-describedby="{{ $decritPar }}" @endif
    {{ $attributes->except('aria-describedby')->class([
        'min-h-24 w-full rounded-md border bg-surface px-3 py-2 text-sm text-text placeholder:text-text-subtle',
        'disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-text-subtle',
        'border-alerte' => $invalide,
        'border-line-field hover:border-ink-500' => ! $invalide,
    ]) }}>{{ $slot }}</textarea>
