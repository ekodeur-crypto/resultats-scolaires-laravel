{{--
    Gabarit de l'espace ÉLÈVE.
    Il ne contient aucune mise en page : il choisit le menu et l'utilisateur, puis délègue à
    la coquille commune layouts/famille. Pour changer le menu : App\Support\Navigation::eleve().

    Usage dans une page Blade :   <x-layouts::eleve title="Résultats"> … </x-layouts::eleve>

    MAQUETTE : l'utilisateur vient des données de démonstration ; au lot 1 ce sera auth()->user().
--}}
@props(['title' => null])

@php($contexte = \App\Support\DonneesDemoEleve::contexte())

<x-layouts::famille
    :title="$title"
    :menu="\App\Support\Navigation::eleve()"
    :utilisateur="$contexte['utilisateur']"
>
    {{ $slot }}
</x-layouts::famille>
