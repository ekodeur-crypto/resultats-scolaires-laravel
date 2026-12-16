{{-- Message : succes, alerte, danger, info. `status` pour une information, `alert` pour une erreur. --}}
@props(['etat' => 'info'])
@php
    $couleurs = match ($etat) {
        'succes' => 'bg-succes-doux text-succes',
        'alerte' => 'bg-alerte-doux text-alerte',
        'danger' => 'bg-danger-doux text-danger',
        default => 'bg-info-doux text-info',
    };
@endphp
<div {{ $attributes->class(['rounded-lg px-4 py-3 text-sm', $couleurs]) }} role="{{ $etat === 'danger' ? 'alert' : 'status' }}">
    {{ $slot }}
</div>
