{{-- Barre de progression (0 à 100). `libelle` sert aux lecteurs d'écran. --}}
@props(['valeur', 'libelle'])
<div {{ $attributes->class('h-1.5 rounded-full bg-line') }} role="progressbar" aria-label="{{ $libelle }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $valeur }}">
    <div class="h-1.5 rounded-full bg-brand-600" style="width: {{ $valeur }}%"></div>
</div>
