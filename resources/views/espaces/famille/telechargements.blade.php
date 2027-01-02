{{-- PDF d'un résultat publié. Variables : $publie, $espace. --}}
@if ($publie->bulletin_id)
    <x-ui.button :href="route($espace.'.documents.telecharger', ['bulletin', $publie->id])" aria-describedby="publication-{{ $publie->id }}" taille="lg" class="mt-4 w-full">
        <x-ui.icon nom="download" />Télécharger le bulletin
    </x-ui.button>
@endif
@if ($publie->document_id)
    <x-ui.button :href="route($espace.'.documents.telecharger', ['releve', $publie->id])" aria-describedby="publication-{{ $publie->id }}" variante="secondaire" taille="lg" class="mt-3 w-full">
        <x-ui.icon nom="download" />Télécharger le relevé
    </x-ui.button>
@endif
