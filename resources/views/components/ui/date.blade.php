{{--
    Choix d'une date sans heure — remplace <input type="date"> (décision 0007). Valeur : « AAAA-MM-JJ ».

    Usage :
        <x-ui.field pour="debut" libelle="Début">
            <x-ui.date id="debut" wire:model="debut" />
        </x-ui.field>

    Même calendrier que x-ui.date-heure, sans l'heure, avec un choix direct de l'année (dates de naissance).
    `min` et `invalide` : voir x-ui.date-heure.
--}}
<x-ui.date-heure :avec-heure="false" {{ $attributes }} />
