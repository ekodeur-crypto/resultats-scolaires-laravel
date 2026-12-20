{{-- Compte désactivé (maquette « Compte désactivé »). Gabarit : layouts::acces. Affichée après une connexion d'un compte désactivé (lot 1). --}}
<x-layouts::acces title="Compte désactivé">
    <x-ui.card class="mx-auto max-w-sm">
        <div class="flex flex-col items-center gap-3 px-1 py-4 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-danger-doux text-danger">
                <x-ui.icon nom="alert" taille="size-6" />
            </span>
            <h1 class="text-lg font-semibold">Compte désactivé</h1>
            <p class="text-[13px] text-text-muted">
                Ce compte a été désactivé. Contactez l’administration de l’établissement pour le réactiver.
            </p>
            <x-ui.button :href="route('connexion')" taille="lg" class="mt-2 w-full">Retour à la connexion</x-ui.button>
        </div>
    </x-ui.card>
</x-layouts::acces>
