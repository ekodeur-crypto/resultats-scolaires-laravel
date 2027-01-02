{{--
    Onglets de section à l'intérieur d'une page (maquette 31 : Bulletins, Relevés de notes…).
    Pour un composant Livewire : l'onglet choisi est une propriété publique du composant.

    Usage :
        <x-ui.onglets :onglets="['bulletins' => 'Bulletins', 'releves' => 'Relevés de notes']" :actif="$onglet">
            … contenu de l'onglet actif …
        </x-ui.onglets>

    - `actif`       clé de l'onglet affiché ;
    - `propriete`   nom de la propriété Livewire à changer (par défaut « onglet ») ;
    - `etiquette`   nom de la série d'onglets pour les lecteurs d'écran.
--}}
@props(['onglets', 'actif', 'propriete' => 'onglet', 'etiquette' => 'Sections'])

@php($groupe = 'onglets-'.\Illuminate\Support\Str::slug($etiquette))
<div role="tablist" aria-label="{{ $etiquette }}" x-data="onglets"
     @keydown="deplacer($event)" @focusout="quitter($event)"
     {{ $attributes->class('flex flex-wrap gap-x-4 border-b border-line sm:gap-x-6') }}>
    @foreach ($onglets as $cle => $libelle)
        @php($estActif = (string) $cle === (string) $actif)
        <button type="button" role="tab" id="{{ $groupe }}-{{ $cle }}"
                aria-selected="{{ $estActif ? 'true' : 'false' }}" tabindex="{{ $estActif ? '0' : '-1' }}"
                aria-controls="{{ $groupe }}-contenu-{{ $cle }}"
                wire:click="$set('{{ $propriete }}', '{{ $cle }}')"
                @class([
                    '-mb-px min-h-11 border-b-2 px-0.5 text-[13px] font-medium',
                    'border-brand-600 text-brand-700' => $estActif,
                    'border-transparent text-text-muted hover:text-text' => ! $estActif,
                ])>
            {{ $libelle }}
        </button>
    @endforeach
</div>
@foreach ($onglets as $cle => $libelle)
    <div role="tabpanel" id="{{ $groupe }}-contenu-{{ $cle }}" aria-labelledby="{{ $groupe }}-{{ $cle }}"
         @if ((string) $cle === (string) $actif) tabindex="0" @else hidden @endif>
        @if ((string) $cle === (string) $actif)
            {{ $slot }}
        @endif
    </div>
@endforeach
