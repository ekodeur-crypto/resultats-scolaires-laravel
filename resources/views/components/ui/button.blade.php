{{--
    Bouton ou lien-bouton (si href). Variantes : primaire, secondaire, discret, danger.
    Tailles : md, sm, lg (44 px, espaces élève et parent).

    `bientot` : action pas encore construite. Le bouton est désactivé et annoncé « Bientôt disponible » ;
    retirer l'attribut quand l'action existe.
--}}
@props(['variante' => 'primaire', 'taille' => 'md', 'href' => null, 'type' => 'button', 'bientot' => false])
@php
    $couleurs = match ($variante) {
        'secondaire' => 'border border-line-field bg-surface text-text hover:bg-surface-muted',
        'discret' => 'border border-transparent bg-transparent text-brand-600 hover:bg-brand-100',
        'danger' => 'border border-transparent bg-danger text-white hover:opacity-90',
        default => 'border border-transparent bg-brand-600 text-white hover:bg-brand-700 hover:text-white',
    };
    $gabarit = match ($taille) {
        'sm' => 'h-8 px-3 text-[13px]',
        'lg' => 'min-h-11 max-w-full px-5 py-2 text-center text-sm wrap-anywhere',
        default => 'h-10 px-4 text-sm',
    };
    $classes = "inline-flex items-center justify-center gap-2 rounded-md font-semibold disabled:cursor-not-allowed disabled:opacity-50 {$gabarit} {$couleurs}";
@endphp
@if ($bientot)
    <button type="button" disabled title="Bientôt disponible" {{ $attributes->class($classes) }}>{{ $slot }}<span class="sr-only"> (bientôt disponible)</span></button>
@elseif ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
