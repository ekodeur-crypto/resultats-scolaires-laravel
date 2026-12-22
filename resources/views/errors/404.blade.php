{{-- Page introuvable (non maquettée, sur le modèle de 403). Affichée par Laravel pour toute réponse 404. --}}
<x-layouts::acces title="Page introuvable">
    <x-ui.page-message titre="Page introuvable" icone="search" :lien="route('espaces')" action="Retour à l’accueil">
        Cette page n’existe pas ou n’existe plus. Vérifiez l’adresse, ou repartez de l’accueil.
    </x-ui.page-message>
</x-layouts::acces>
