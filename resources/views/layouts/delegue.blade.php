{{--
    Gabarit de l'ADMINISTRATEUR DÉLÉGUÉ (maquette « Administrateur délégué · Accueil »).
    Il ne contient aucune mise en page : il choisit le menu réduit et l'utilisateur, puis délègue à
    la coquille commune layouts/espace. Pour changer le menu : App\Support\Navigation::delegue().

    Usage dans une page Blade :   <x-layouts::delegue title="Accueil"> … </x-layouts::delegue>

    MAQUETTE : au lot 1, l'administrateur délégué n'a plus de gabarit à part : il utilise l'espace Administration
    dont le menu est filtré par ses permissions (Autorisation::peut()). Ce gabarit disparaîtra alors.
--}}
@props(['title' => null])

@php($contexte = \App\Support\DonneesDemoDelegue::contexte())

<x-layouts::espace
    :title="$title"
    :menu="\App\Support\Navigation::delegue()"
    :utilisateur="\App\Support\Autorisation\Espaces::identite(auth()->user(), 'administration')"
    :annee="$contexte['annee']"
>
    {{ $slot }}
</x-layouts::espace>
