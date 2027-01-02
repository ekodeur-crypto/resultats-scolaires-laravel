{{--
    Un élément du menu latéral.
    - Actif (la route courante correspond au motif) : fond brand-100, texte brand-700, aria-current.
    - Sans route : l'écran existe dans le canevas mais pas encore dans l'application. Il reste
      visible pour montrer la structure finale, mais n'est pas cliquable (aria-disabled).

    @param  array  $lien  ['libelle', 'icone', 'route', 'actif'] (App\Support\Navigation)
    @param  bool   $reductible  la barre peut se réduire aux icônes (grand écran)
--}}
@props(['lien', 'reductible' => false])

@php
    $actif = $lien['actif'] && request()->routeIs($lien['actif']);
    $base = 'flex h-9 items-center gap-3 rounded-md px-3 text-sm';
@endphp

@if ($lien['route'])
    <a href="{{ route($lien['route']) }}"
       @if ($actif) aria-current="page" @endif
       @if ($reductible)
           :title="menuReduit ? @js($lien['libelle']) : null"
           :class="menuReduit ? 'lg:justify-center lg:px-0' : ''"
       @endif
       @class([
           $base,
           'bg-brand-100 font-medium text-brand-700 hover:text-brand-700' => $actif,
           'text-text-muted hover:bg-surface-muted hover:text-text' => ! $actif,
       ])>
        <x-ui.icon :nom="$lien['icone']" taille="size-4.5" />
        <span class="truncate" @if ($reductible) :class="menuReduit ? 'lg:sr-only' : ''" @endif>{{ $lien['libelle'] }}</span>
    </a>
@else
    <span aria-disabled="true" title="Écran pas encore disponible" class="{{ $base }} cursor-not-allowed text-text-muted opacity-60"
          @if ($reductible) :class="menuReduit ? 'lg:justify-center lg:px-0' : ''" @endif>
        <x-ui.icon :nom="$lien['icone']" taille="size-4.5" />
        <span class="truncate" @if ($reductible) :class="menuReduit ? 'lg:sr-only' : ''" @endif>{{ $lien['libelle'] }}</span>
        <span class="sr-only">(bientôt disponible)</span>
    </span>
@endif
