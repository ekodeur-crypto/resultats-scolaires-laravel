{{--
    Un onglet de la barre du bas (espaces élève et parent).
    - Actif (la route courante correspond au motif) : texte brand-600, aria-current.
    - Sans route : écran du canevas pas encore construit, affiché désactivé (comme layouts/parts/lien-menu).
    - `pastille` : petit point d'alerte (ex. notifications non lues) ; un texte pour lecteurs d'écran le double.

    @param  array  $lien  ['libelle', 'icone', 'route', 'actif', 'pastille'?] (App\Support\Navigation)
--}}
@props(['lien'])

@php
    $actif = $lien['actif'] && request()->routeIs($lien['actif']);
    $base = 'flex h-16 flex-col items-center justify-center gap-1 text-xs';
@endphp

@if ($lien['route'])
    <a href="{{ route($lien['route']) }}"
       @if ($actif) aria-current="page" @endif
       @class([
           $base,
           'font-medium text-brand-600 hover:text-brand-600' => $actif,
           'text-text-muted hover:text-text' => ! $actif,
       ])>
        <span class="relative">
            <x-ui.icon :nom="$lien['icone']" taille="size-5" />
            @if ($lien['pastille'] ?? false)
                <span class="absolute -right-1 -top-0.5 size-2 rounded-full bg-danger" aria-hidden="true"></span>
                <span class="sr-only">(nouveautés)</span>
            @endif
        </span>
        {{ $lien['libelle'] }}
    </a>
@else
    <span aria-disabled="true" title="Écran pas encore disponible" class="{{ $base }} cursor-not-allowed text-text-muted opacity-60">
        <x-ui.icon :nom="$lien['icone']" taille="size-5" />
        {{ $lien['libelle'] }}
        <span class="sr-only">(bientôt disponible)</span>
    </span>
@endif
