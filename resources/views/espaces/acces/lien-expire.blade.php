{{-- Lien de réinitialisation expiré, déjà utilisé ou incorrect (maquette 6). --}}
<x-layouts::acces title="Lien expiré">
    <x-ui.page-message titre="Lien expiré" icone="clock" etat="alerte" :lien="route('mot-de-passe.oublie')" action="Demander un nouveau lien">
        Ce lien n’est plus valable ou a déjà servi.
    </x-ui.page-message>
</x-layouts::acces>
