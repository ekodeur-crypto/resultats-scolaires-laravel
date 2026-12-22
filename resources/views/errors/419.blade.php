{{-- Session expirée (non maquettée, sur le modèle de 403) : formulaire envoyé avec un jeton CSRF périmé. --}}
<x-layouts::acces title="Session expirée">
    <x-ui.page-message titre="Session expirée" icone="clock" etat="alerte" :lien="route('espaces')" action="Retour à l’accueil">
        Vous êtes resté longtemps sans activité. Rien n’a été enregistré : rouvrez la page et recommencez.
    </x-ui.page-message>
</x-layouts::acces>
