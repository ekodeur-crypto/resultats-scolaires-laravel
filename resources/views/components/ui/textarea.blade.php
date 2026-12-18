{{--
    Zone de texte de plusieurs lignes (motifs, justifications) aux dimensions des maquettes.

    Usage :
        <label for="motif">Motif de la correction (obligatoire)</label>
        <x-ui.textarea id="motif" wire:model="motif" placeholder="Expliquez pourquoi…" :invalide="$errors->has('motif')" />

    - `invalide`  bordure d'alerte + aria-invalid (le message reste à écrire à côté).
--}}
@props(['invalide' => false])

<textarea
    @if ($invalide) aria-invalid="true" @endif
    {{ $attributes->class([
        'min-h-24 w-full rounded-md border bg-surface px-3 py-2 text-sm text-text placeholder:text-text-subtle',
        'disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-text-subtle',
        'border-alerte' => $invalide,
        'border-line-field hover:border-ink-500' => ! $invalide,
    ]) }}>{{ $slot }}</textarea>
