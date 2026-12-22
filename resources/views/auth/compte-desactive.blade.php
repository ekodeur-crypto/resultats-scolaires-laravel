{{-- Compte désactivé (maquette « Compte désactivé »). Gabarit : layouts::acces. Affichée après une connexion d'un compte désactivé (lot 1). --}}
<x-layouts::acces title="Compte désactivé">
    <x-ui.page-message titre="Compte désactivé" etat="danger" :lien="route('connexion')" action="Retour à la connexion">
        Ce compte a été désactivé. Contactez l’administration de l’établissement pour le réactiver.
    </x-ui.page-message>
</x-layouts::acces>
