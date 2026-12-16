{{-- Statut en pilule : toujours un libellé, jamais la couleur seule (DESIGN.md § 2.3). --}}
@props(['etat' => 'neutre', 'icone' => null])
@php
    $couleurs = match ($etat) {
        'succes' => 'bg-succes-doux text-succes',
        'alerte' => 'bg-alerte-doux text-alerte',
        'danger' => 'bg-danger-doux text-danger',
        'info' => 'bg-info-doux text-info',
        'verrouille' => 'bg-ink-200 text-text-muted',
        default => 'bg-surface-sunken text-text-muted',
    };
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium', $couleurs]) }}>
    @if ($icone)
        <x-ui.icon :nom="$icone" taille="size-3" />
    @endif
    {{ $slot }}
</span>
