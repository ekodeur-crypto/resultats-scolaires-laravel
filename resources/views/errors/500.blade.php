{{-- Erreur du serveur (non maquettée, sur le modèle de 403). Affichée quand APP_DEBUG=false ; le détail est dans les logs. --}}
<x-layouts::acces title="Erreur du serveur">
    <x-ui.page-message titre="Un problème est survenu" etat="danger" :lien="route('espaces')" action="Retour à l’accueil">
        La page n’a pas pu s’afficher. Réessayez dans quelques minutes ; si le problème continue, prévenez l’administration.
    </x-ui.page-message>
</x-layouts::acces>
