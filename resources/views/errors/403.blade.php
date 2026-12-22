{{--
    Page « Accès non autorisé » (maquette « Accès refusé »). Laravel l'affiche automatiquement pour toute
    réponse 403 : abort(403), Policy qui refuse (SEC-001, SEC-002). Elle ne dit jamais POURQUOI en détail
    (pas de trace technique à l'écran : règles § 6).
--}}
<x-layouts::acces title="Accès non autorisé">
    <x-ui.page-message titre="Accès non autorisé" icone="lock" etat="alerte" :lien="route('espaces')" action="Retour à l’accueil">
        Votre profil n’a pas les droits pour consulter cette page. Si vous pensez que c’est une erreur, contactez le proviseur.
    </x-ui.page-message>
</x-layouts::acces>
