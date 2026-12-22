{{-- Compte désactivé ou suspendu (maquette « Compte désactivé »). Affichée seulement après un mot de passe correct, ou quand le compte est coupé en cours de session (SEC-007). --}}
@php($suspendu = session('statut_compte') === 'suspendu')
<x-layouts::acces title="Compte {{ $suspendu ? 'suspendu' : 'désactivé' }}">
    <x-ui.page-message titre="Compte {{ $suspendu ? 'suspendu' : 'désactivé' }}" etat="danger" :lien="route('connexion')" action="Retour à la connexion">
        Ce compte a été {{ $suspendu ? 'suspendu' : 'désactivé' }}. Contactez l’administration de l’établissement pour le réactiver.
    </x-ui.page-message>
</x-layouts::acces>
