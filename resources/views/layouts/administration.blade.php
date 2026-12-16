{{--
    Gabarit de l'espace ADMINISTRATION (proviseur, administrateurs délégués).
    Il ne contient aucune mise en page : il choisit le menu et l'utilisateur, puis délègue à
    la coquille commune layouts/espace. Pour changer le menu : App\Support\Navigation::administration().

    Usage dans une page Blade :   <x-layouts::administration title="Notes"> … </x-layouts::administration>
    Usage dans un composant Livewire : gabarit par défaut (config/livewire.php, component_layout).

    MAQUETTE : l'utilisateur vient des données de démonstration ; au lot 1 ce sera auth()->user().
--}}
@props(['title' => null])

@php($contexte = \App\Support\DonneesDemo::contexte())

<x-layouts::espace
    :title="$title"
    :menu="\App\Support\Navigation::administration()"
    :utilisateur="$contexte['utilisateur']"
    :annee="$contexte['annee']"
>
    {{ $slot }}
</x-layouts::espace>
