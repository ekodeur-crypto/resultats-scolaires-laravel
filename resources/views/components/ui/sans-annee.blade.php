{{--
    Écran bloqué tant qu'aucune année scolaire n'existe ou n'est ouverte.
    Oriente vers la création ou la liste des années, selon les droits du compte.
--}}
@props(['titre' => 'Aucune année scolaire'])

<x-ui.etat-vide icone="calendar" :titre="$titre" {{ $attributes }}>
    {{ $slot->isEmpty() ? 'Créez une année scolaire, puis activez-la. Les classes, les élèves et les examens s’y rattachent.' : $slot }}
    <x-slot:actions>
        @page('administration.annees.create')
            <x-ui.button :href="route('administration.annees.create')">Créer une année scolaire</x-ui.button>
        @endpage
        @page('administration.annees.index')
            <x-ui.button variante="secondaire" :href="route('administration.annees.index')">Voir les années scolaires</x-ui.button>
        @endpage
    </x-slot:actions>
</x-ui.etat-vide>
