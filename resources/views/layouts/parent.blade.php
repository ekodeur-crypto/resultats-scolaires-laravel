{{--
    Gabarit de l'espace PARENT.
    Il ne contient aucune mise en page : il choisit le menu et l'utilisateur, puis délègue à
    la coquille commune layouts/famille. Pour changer le menu : App\Support\Navigation::parent().

    Usage dans une page Blade :   <x-layouts::parent title="Résultats"> … </x-layouts::parent>

    MAQUETTE : l'utilisateur vient des données de démonstration ; au lot 1 ce sera auth()->user().
--}}
@props(['title' => null])

@php($contexte = \App\Support\DonneesDemoParent::contexte())

<x-layouts::famille
    :title="$title"
    :menu="\App\Support\Navigation::parent()"
    :utilisateur="$contexte['utilisateur']"
>
    {{ $slot }}
</x-layouts::famille>
