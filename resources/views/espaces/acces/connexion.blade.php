{{--
    Connexion (maquette 1 · desktop et mobile).

    MAQUETTE (lot 0) : le formulaire n'identifie personne et mène au choix de l'espace.
    Lot 1 : authentification réelle (SEC-001), limitation des tentatives, journal des connexions (F-AUD-001),
    message identique que l'adresse ou le mot de passe soit faux, comptes désactivés vers auth/compte-desactive.

    @var bool  $erreur  état « identifiants refusés » (maquette « Connexion avec erreur », route connexion.erreur)
--}}
@props(['erreur' => false])

<x-layouts::connexion title="Connexion">
    <x-slot:pied>Espace réservé aux utilisateurs autorisés.</x-slot:pied>

    <div class="flex flex-col gap-1.5">
        <h1 class="text-2xl font-semibold tracking-tight">Connexion</h1>
        <p class="text-sm text-text-muted">Accédez à votre espace.</p>
    </div>

    @if ($erreur)
        <x-ui.alert etat="danger" id="connexion-erreur" class="flex items-start gap-2">
            <x-ui.icon nom="alert" class="mt-0.5" />
            Adresse e-mail ou mot de passe incorrect. Il vous reste 2 essais avant un blocage temporaire.
        </x-ui.alert>
    @endif

    <form method="POST" action="{{ route('connexion.store') }}" class="flex flex-col gap-5" novalidate>
        @csrf

        <x-ui.field pour="email" libelle="Adresse e-mail">
            <x-ui.input id="email" name="email" type="email" autocomplete="username" autofocus required
                        :value="old('email')" :invalide="$erreur"
                        :aria-describedby="$erreur ? 'connexion-erreur' : null" class="w-full" />
        </x-ui.field>

        {{-- Champ mot de passe avec bouton « Afficher / Masquer » (Alpine, fourni par Livewire) --}}
        <x-ui.field pour="password" libelle="Mot de passe" x-data="{ visible: false }">
            <div class="relative">
                <x-ui.input id="password" name="password" type="password" autocomplete="current-password" required
                            x-bind:type="visible ? 'text' : 'password'"
                            :invalide="$erreur"
                            :aria-describedby="$erreur ? 'connexion-erreur' : null"
                            class="w-full pr-28" />
                <button type="button"
                        x-on:click="visible = ! visible"
                        class="absolute inset-y-0 right-0 flex min-w-11 items-center gap-1.5 rounded-md px-3 text-[13px] font-medium text-brand-600 hover:text-brand-700">
                    <x-ui.icon nom="eye" x-show="! visible" />
                    <x-ui.icon nom="eye-off" x-show="visible" x-cloak />
                    <span x-text="visible ? 'Masquer' : 'Afficher'">Afficher</span>
                    <span class="sr-only"> le mot de passe</span>
                </button>
            </div>
        </x-ui.field>

        <x-ui.button type="submit" class="w-full">Se connecter</x-ui.button>

        <p class="text-center text-sm">
            <a href="{{ route('mot-de-passe.oublie') }}" class="inline-flex min-h-11 items-center">Mot de passe oublié ?</a>
        </p>
    </form>
</x-layouts::connexion>
