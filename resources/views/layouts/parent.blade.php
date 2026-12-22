{{--
    Gabarit de l'espace PARENT.
    Il ne contient aucune mise en page : il choisit le menu et l'utilisateur, puis délègue à
    la coquille commune layouts/famille. Pour changer le menu : App\Support\Navigation::parent().

    Usage dans une page Blade :   <x-layouts::parent title="Résultats"> … </x-layouts::parent>

    L'utilisateur est le compte connecté.
--}}
@props(['title' => null])

<x-layouts::famille
    :title="$title"
    :menu="\App\Support\Navigation::pour(auth()->user(), \App\Support\Navigation::parent())"
    :utilisateur="\App\Support\Autorisation\Espaces::identite(auth()->user(), 'parent')"
>
    {{ $slot }}
</x-layouts::famille>
