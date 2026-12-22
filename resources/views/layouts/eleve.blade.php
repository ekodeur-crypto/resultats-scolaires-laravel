{{--
    Gabarit de l'espace ÉLÈVE.
    Il ne contient aucune mise en page : il choisit le menu et l'utilisateur, puis délègue à
    la coquille commune layouts/famille. Pour changer le menu : App\Support\Navigation::eleve().

    Usage dans une page Blade :   <x-layouts::eleve title="Résultats"> … </x-layouts::eleve>

    L'utilisateur est le compte connecté.
--}}
@props(['title' => null])

<x-layouts::famille
    :title="$title"
    :menu="\App\Support\Navigation::pour(auth()->user(), \App\Support\Navigation::eleve())"
    :utilisateur="\App\Support\Autorisation\Espaces::identite(auth()->user(), 'eleve')"
>
    {{ $slot }}
</x-layouts::famille>
