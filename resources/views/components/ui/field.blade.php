{{--
    Champ de formulaire complet : libellé, contrôle, aide et message d'erreur.

    Usage :
        <x-ui.field pour="nom" libelle="Nom">
            <x-ui.input id="nom" wire:model="nom" class="w-full" />
        </x-ui.field>

    - `pour`      id du contrôle (relie le <label> et le message d'erreur) ;
    - `cle`       propriété validée, si elle diffère de `pour` (ex. cle="etablissement.nom") ;
    - `aide`      texte d'aide sous le champ ; ajouter aria-describedby="{pour}-aide" sur le contrôle.

    La bordure d'alerte, aria-invalid et aria-describedby viennent du contrôle, d'après son wire:model.
--}}
@props(['pour', 'libelle', 'cle' => null, 'aide' => null])

<div {{ $attributes }}>
    <label for="{{ $pour }}" class="mb-1.5 block text-[13px] font-medium text-text">{{ $libelle }}</label>
    {{ $slot }}
    @if ($aide)
        <p id="{{ $pour }}-aide" class="mt-1 text-xs text-text-muted">{{ $aide }}</p>
    @endif
    <x-ui.erreur :pour="$pour" :cle="$cle ?? $pour" />
</div>
