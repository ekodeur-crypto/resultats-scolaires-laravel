{{--
    Page « Accès non autorisé » (maquette « Accès refusé »). Laravel l'affiche automatiquement pour toute
    réponse 403 : abort(403), Policy qui refuse (SEC-001, SEC-002). Elle ne dit jamais POURQUOI en détail
    (pas de trace technique à l'écran : règles § 6).
--}}
<x-layouts::acces title="Accès non autorisé">
    <x-ui.card class="mx-auto max-w-sm">
        <div class="flex flex-col items-center gap-3 px-1 py-4 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-alerte-doux text-alerte">
                <x-ui.icon nom="lock" taille="size-6" />
            </span>
            <h1 class="text-lg font-semibold">Accès non autorisé</h1>
            <p class="text-[13px] text-text-muted">
                Votre profil n’a pas les droits pour consulter cette page. Si vous pensez que c’est une erreur, contactez le proviseur.
            </p>
            <x-ui.button :href="route('espaces')" taille="lg" class="mt-2 w-full">Retour à l’accueil</x-ui.button>
        </div>
    </x-ui.card>
</x-layouts::acces>
