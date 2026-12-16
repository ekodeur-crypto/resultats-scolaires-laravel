{{-- Chiffre clé + libellé. --}}
@props(['libelle', 'valeur'])
<div {{ $attributes->class('rounded-lg border border-line bg-surface p-5') }}>
    <p class="text-[13px] text-text-muted">{{ $libelle }}</p>
    <p class="chiffres mt-2 text-chiffre">{{ $valeur }}</p>
</div>
