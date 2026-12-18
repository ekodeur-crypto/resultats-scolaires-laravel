{{--
    Onglets de section à l'intérieur d'une page (maquette 31 : Bulletins, Relevés de notes…).
    Pour un composant Livewire : l'onglet choisi est une propriété publique du composant.

    Usage :
        <x-ui.onglets :onglets="['bulletins' => 'Bulletins', 'releves' => 'Relevés de notes']" :actif="$onglet" />

    - `actif`       clé de l'onglet affiché ;
    - `propriete`   nom de la propriété Livewire à changer (par défaut « onglet ») ;
    - `etiquette`   nom de la série d'onglets pour les lecteurs d'écran.
--}}
@props(['onglets', 'actif', 'propriete' => 'onglet', 'etiquette' => 'Sections'])

<div role="tablist" aria-label="{{ $etiquette }}" {{ $attributes->class('flex flex-wrap gap-x-6 border-b border-line') }}>
    @foreach ($onglets as $cle => $libelle)
        @php($estActif = (string) $cle === (string) $actif)
        <button type="button" role="tab" aria-selected="{{ $estActif ? 'true' : 'false' }}"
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
