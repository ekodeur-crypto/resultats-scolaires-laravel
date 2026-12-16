{{--
    Gabarit de l'espace ENSEIGNANT.
    Même coquille que l'administration (layouts/espace), avec le menu réduit de l'enseignant.
    Pour changer le menu : App\Support\Navigation::enseignant().

    Usage dans une page Blade :   <x-layouts::enseignant title="Mes classes"> … </x-layouts::enseignant>
    Usage dans un composant Livewire : #[Layout('layouts::enseignant')] sur la classe.

    MAQUETTE : l'utilisateur vient des données de démonstration ; au lot 1 ce sera auth()->user().
--}}
@props(['title' => null])

@php($contexte = \App\Support\DonneesDemoEnseignant::contexte())

<x-layouts::espace
    :title="$title"
    :menu="\App\Support\Navigation::enseignant()"
    :utilisateur="$contexte['utilisateur']"
    :annee="$contexte['annee']"
>
    {{ $slot }}
</x-layouts::espace>
