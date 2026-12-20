{{--
    Connexion (maquette « Connexion avec erreur »). Gabarit : layouts::acces.
    MAQUETTE : le formulaire n'envoie rien ; `/connexion/erreur` affiche l'état avec erreur.

    À faire au lot 1 : vraie authentification, limitation des tentatives avec blocage temporaire, message d'erreur
    identique que l'identifiant ou le mot de passe soit faux (on ne révèle jamais lequel), comptes désactivés
    redirigés vers auth/compte-desactive, journal des échecs (RB-AUD-002).
--}}
@props(['erreur' => false])

<x-layouts::acces title="Connexion">
    <x-ui.card class="mx-auto max-w-sm">
        <div class="flex flex-col items-center gap-2 px-1 py-2">
            <img src="{{ asset('images/logo-cs2a.png') }}" alt="Logo CS2A" class="size-14 rounded-full object-cover">
            <h1 class="text-xl font-semibold">Connexion</h1>
        </div>

        @if ($erreur)
            <x-ui.alert etat="danger" class="mt-4 flex items-start gap-2">
                <x-ui.icon nom="alert" class="mt-0.5" />
                Identifiant ou mot de passe incorrect. Il vous reste 2 essais avant un blocage temporaire.
            </x-ui.alert>
        @endif

        <div class="mt-4 space-y-4">
            <div>
                <label for="identifiant" class="mb-1.5 block text-[13px] font-medium">Identifiant</label>
                <x-ui.input id="identifiant" autocomplete="username" value="{{ $erreur ? 'marie@cs2a.tg' : '' }}" :invalide="$erreur" class="w-full" />
            </div>
            <div>
                <label for="mot-de-passe" class="mb-1.5 block text-[13px] font-medium">Mot de passe</label>
                <x-ui.input id="mot-de-passe" type="password" autocomplete="current-password" value="{{ $erreur ? 'motdepasse' : '' }}" :invalide="$erreur" class="w-full" />
            </div>
            {{-- TODO lot 1 : <form method="POST"> avec @csrf et type="submit". --}}
            <x-ui.button taille="lg" class="w-full">Se connecter</x-ui.button>
        </div>

        <p class="mt-4 text-center">
            <a href="#" class="inline-flex min-h-11 items-center text-[13px] font-medium">Mot de passe oublié ?</a>
        </p>
    </x-ui.card>
</x-layouts::acces>
