{{--
    Lien expiré (maquette 6). Le jeton n’est plus valable, a déjà servi, ou le compte est désactivé.
--}}
<x-layouts::acces title="Lien expiré">
    <x-ui.page-message titre="Lien expiré" icone="clock" etat="alerte" :lien="route('mot-de-passe.oublie')" action="Demander un nouveau lien">
        Ce lien n’est plus valable ou a déjà servi.
    </x-ui.page-message>
</x-layouts::acces>
